<#
.SYNOPSIS
EduKSX-Flow aktualisieren: Pull Request mergen, main auschecken, Image «eduksx-flow» bauen und im eigenen Docker starten.

.DESCRIPTION
Aufruf unter Windows: scripts\flow-aktualisieren.cmd doppelklicken. Ohne Klon des Repositorys legt das Script ihn im
aktuellen Ordner an. Gemergt wird nur nach Rückfrage und nur, wenn die Prüfungen auf GitHub bestanden sind.
Einstellungen stehen in docker\.env (nie im Repository). Daten liegen im Docker-Volume und bleiben erhalten; vor jedem
Update entsteht darin eine Sicherung. Startet der neue Stand nicht, läuft danach wieder der vorherige.

.PARAMETER PullRequest
Nummer des Pull Requests. Ohne Angabe schlägt das Script die offenen Pull Requests vor.

.PARAMETER OhneMerge
Nichts mergen, nur main holen und ausrollen.

.PARAMETER Zweig
Diesen Zweig ausrollen statt main, zum Ansehen vor dem Merge. Mergt nicht.

.PARAMETER Ordner
Ordner des Klons. Ohne Angabe der Ordner dieses Scripts bzw. .\EduKSX-Flow.
#>
[CmdletBinding()]
param(
    [int]$PullRequest = 0,
    [switch]$OhneMerge,
    [ValidatePattern('^[A-Za-z0-9][A-Za-z0-9._/-]*$')]
    [string]$Zweig = 'main',
    [string]$Ordner = ''
)

Set-StrictMode -Version 2.0
$ErrorActionPreference = 'Stop'
try { [Console]::OutputEncoding = New-Object System.Text.UTF8Encoding $false } catch { Write-Verbose 'Konsole ohne UTF-8' }

$Repo = 'MarkusKeller8200/EduKSX-Flow'
$Name = 'eduksx-flow'
$script:Neu = "${Name}:local"
$script:Vorher = "${Name}:vorher"

function Write-Schritt([string]$Text) { Write-Host "`n==> $Text" -ForegroundColor Cyan }

# Programm starten; bei einem Fehler abbrechen
function Invoke-Programm([string]$Programm, [string[]]$Angaben, [string]$Fehler) {
    & $Programm @Angaben | Out-Host
    if ($LASTEXITCODE -ne 0) { throw $Fehler }
}

# Ausgabe eines Programms lesen; ohne Meldungen, $null bei einem Fehler
function Get-Ausgabe([string]$Programm, [string[]]$Angaben) {
    $alt = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try { $text = & $Programm @Angaben 2>$null } finally { $ErrorActionPreference = $alt }
    if ($LASTEXITCODE -ne 0) { return $null }
    return (@($text) -join "`n").Trim()
}

# Befehl der Anwendung im Container: Ausgabe zeigen, Protokollmeldungen weglassen
function Invoke-Artisan([string[]]$Angaben) {
    $alt = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try { & docker exec -u www-data $Name php artisan @Angaben 2>$null | Out-Host } finally { $ErrorActionPreference = $alt }
    return $LASTEXITCODE -eq 0
}

function Test-Programm([string]$Programm) { return $null -ne (Get-Command $Programm -ErrorAction SilentlyContinue) }

function Read-Ja([string]$Frage) { return (Read-Host "$Frage [j/N]") -match '^\s*(j|ja)\s*$' }

function Assert-Voraussetzung {
    if (-not (Test-Programm 'git')) { throw 'Git fehlt: https://git-scm.com/download/win' }
    if (-not (Test-Programm 'docker')) { throw 'Docker fehlt: https://www.docker.com/products/docker-desktop/' }
    if ($null -eq (Get-Ausgabe 'docker' @('info', '--format', '{{.ServerVersion}}'))) { throw 'Docker läuft nicht. Bitte Docker Desktop starten.' }
    if ($null -eq (Get-Ausgabe 'docker' @('compose', 'version'))) { throw 'Docker Compose fehlt. Bitte Docker Desktop aktualisieren.' }
}

function Get-KlonOrdner {
    if ($Ordner) { return $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($Ordner) }
    $eltern = Split-Path -Parent $PSScriptRoot
    if ($eltern -and (Test-Path (Join-Path $eltern 'docker/compose.yaml'))) { return $eltern }
    return Join-Path (Get-Location).Path 'EduKSX-Flow'
}

# Klon anlegen bzw. prüfen; eigene Änderungen nie überschreiben
function Initialize-Klon([string]$Pfad) {
    if (-not (Test-Path $Pfad)) {
        Write-Schritt "Repository klonen nach $Pfad"
        Invoke-Programm 'git' @('clone', "https://github.com/$Repo.git", $Pfad) 'Das Repository lässt sich nicht klonen.'
    }
    Set-Location $Pfad
    $adresse = Get-Ausgabe 'git' @('remote', 'get-url', 'origin')
    if ("$adresse" -notmatch "[:/]$([regex]::Escape($Repo))(\.git)?/?$") { throw "$Pfad ist kein Klon von $Repo." }
    if (Get-Ausgabe 'git' @('status', '--porcelain', '--untracked-files=no')) {
        throw "In $Pfad gibt es nicht eingecheckte Änderungen. Zuerst einchecken oder verwerfen (git status)."
    }
}

function Test-GitHubZugang { return (Test-Programm 'gh') -and $null -ne (Get-Ausgabe 'gh' @('auth', 'token', '--hostname', 'github.com')) }

function Get-Json([string[]]$Angaben) {
    $text = Get-Ausgabe 'gh' $Angaben
    if ($null -eq $text) { throw "GitHub antwortet nicht (gh $($Angaben -join ' '))." }
    return $text | ConvertFrom-Json
}

function Select-PullRequest {
    if ($PullRequest -gt 0) { return $PullRequest }
    # @(…) um die Variable: Windows PowerShell gibt eine JSON-Liste sonst als ein Element weiter
    $antwort = Get-Json @('pr', 'list', '--repo', $Repo, '--base', 'main', '--state', 'open', '--json', 'number,title')
    $offen = @($antwort | ForEach-Object { $_ })
    if ($offen.Count -eq 0) { Write-Host 'Kein offener Pull Request.'; return 0 }
    Write-Host 'Offene Pull Requests:'
    foreach ($pr in $offen) { Write-Host "  #$($pr.number)  $($pr.title)" }
    $wahl = Read-Host 'Nummer zum Mergen (leer = nichts mergen)'
    if ($wahl -notmatch '^\s*#?(\d+)\s*$') { return 0 }
    $nummer = [int]$Matches[1]
    if (@($offen | Where-Object { $_.number -eq $nummer }).Count -eq 0) { throw "#$nummer ist kein offener Pull Request auf main." }
    return $nummer
}

# Ergebnis der Prüfungen: 'ok', 'offen' oder 'fehler'
function Get-Pruefstand($Pr) {
    $pruefungen = @($Pr.statusCheckRollup | Where-Object { $_ })
    if ($pruefungen.Count -eq 0) { return 'offen' }
    $stand = 'ok'
    foreach ($p in $pruefungen) {
        $felder = $p.PSObject.Properties.Name
        $wert = if ($felder -contains 'state') { $p.state } elseif ($p.status -ne 'COMPLETED') { 'PENDING' } else { $p.conclusion }
        if ($wert -in 'SUCCESS', 'SKIPPED', 'NEUTRAL') { continue }
        if ($wert -in 'PENDING', 'EXPECTED') { if ($stand -eq 'ok') { $stand = 'offen' }; continue }
        $stand = 'fehler'
    }
    return $stand
}

function Merge-PullRequest {
    if (-not (Test-GitHubZugang)) {
        Write-Host "Zum Mergen aus dem Script braucht es die GitHub CLI (https://cli.github.com), einmal angemeldet mit «gh auth login»."
        Write-Host "Ohne sie: im Browser mergen, danach hier weiterfahren. https://github.com/$Repo/pulls"
        if (Read-Ja 'Seite im Browser öffnen?') { Start-Process "https://github.com/$Repo/pulls" }
        [void](Read-Host 'Weiter mit Enter')
        return
    }
    $nummer = Select-PullRequest
    if ($nummer -eq 0) { return }
    $pr = Get-Json @('pr', 'view', "$nummer", '--repo', $Repo, '--json', 'number,title,url,state,isDraft,baseRefName,headRefOid,mergeable,changedFiles,additions,deletions,statusCheckRollup')
    Write-Host "`n#$($pr.number)  $($pr.title)`n$($pr.url)"
    Write-Host "$($pr.changedFiles) Dateien, +$($pr.additions) -$($pr.deletions)"
    if ($pr.state -eq 'MERGED') { Write-Host 'Schon gemergt.'; return }
    if ($pr.state -ne 'OPEN' -or $pr.baseRefName -ne 'main') { throw "#$nummer ist nicht offen oder zielt nicht auf main." }
    if ($pr.mergeable -eq 'CONFLICTING') { throw "#$nummer hat Konflikte mit main." }
    if ($pr.isDraft) {
        if (-not (Read-Ja 'Noch ein Entwurf. Auf «Bereit zur Prüfung» setzen? Danach laufen alle Prüfungen')) { return }
        Invoke-Programm 'gh' @('pr', 'ready', "$nummer", '--repo', $Repo) 'Der Entwurf lässt sich nicht umstellen.'
        throw 'Umgestellt. Die Prüfungen laufen jetzt; das Script danach nochmals starten.'
    }
    switch (Get-Pruefstand $pr) {
        'offen' { throw "Die Prüfungen von #$nummer laufen noch oder fehlen. Später nochmals starten." }
        'fehler' { throw "Prüfungen von #$nummer sind fehlgeschlagen: $($pr.url)/checks" }
    }
    Write-Host 'Prüfungen: bestanden'
    if (-not (Read-Ja "#$nummer jetzt in main mergen?")) { Write-Host 'Nicht gemergt.'; return }
    # --match-head-commit: nur der eben gezeigte Stand wird gemergt
    Invoke-Programm 'gh' @('pr', 'merge', "$nummer", '--repo', $Repo, '--squash', '--match-head-commit', $pr.headRefOid) "#$nummer lässt sich nicht mergen."
    Write-Host "#$nummer ist gemergt."
}

function Update-Klon {
    Write-Schritt "Stand von GitHub holen ($Zweig)"
    Invoke-Programm 'git' @('fetch', '--quiet', 'origin', "+refs/heads/${Zweig}:refs/remotes/origin/$Zweig") "Der Zweig $Zweig lässt sich nicht holen."
    if ($null -ne (Get-Ausgabe 'git' @('show-ref', '--verify', "refs/heads/$Zweig"))) {
        Invoke-Programm 'git' @('checkout', '--quiet', $Zweig) "Der Zweig $Zweig lässt sich nicht auschecken."
        Invoke-Programm 'git' @('merge', '--ff-only', '--quiet', "origin/$Zweig") "Der lokale Zweig $Zweig weicht von GitHub ab. Bitte von Hand zusammenführen."
    } else {
        Invoke-Programm 'git' @('checkout', '--quiet', '-b', $Zweig, '--track', "origin/$Zweig") "Der Zweig $Zweig lässt sich nicht auschecken."
    }
    Write-Host (Get-Ausgabe 'git' @('log', '-1', '--format=%h %s'))
    if (-not (Test-Path 'docker/compose.yaml')) { throw "Auf $Zweig liegt noch kein Docker-Aufbau. Zuerst den Pull Request mit dem Modul mergen." }
}

function Test-PortFrei([int]$Port) {
    $lauscher = New-Object System.Net.Sockets.TcpListener ([System.Net.IPAddress]::Loopback), $Port
    try { $lauscher.Start(); return $true } catch { return $false } finally { $lauscher.Stop() }
}

# Einstellungen für den ersten Start: freier Port, nur auf diesem Rechner erreichbar
function Initialize-Einstellung {
    if (Test-Path '.env') { return }
    $port = 8090..8109 | Where-Object { Test-PortFrei $_ } | Select-Object -First 1
    if (-not $port) { throw 'Kein freier Port zwischen 8090 und 8109. Bitte FLOW_PORT in docker\.env setzen.' }
    Write-Schritt 'docker\.env für den ersten Start anlegen'
    $zeilen = "FLOW_PORT=$port`nAPP_URL=http://localhost:$port`nAPP_ENV=staging`nSESSION_SECURE_COOKIE=false`n"
    [System.IO.File]::WriteAllText((Join-Path (Get-Location).Path '.env'), $zeilen)
}

# Ein fremder Container mit gleichem Namen wird nie ersetzt
function Assert-NameFrei {
    foreach ($container in $Name, "$Name-scheduler") {
        $besitzer = Get-Ausgabe 'docker' @('container', 'inspect', '-f', '{{index .Config.Labels `com.docker.compose.project`}}', $container)
        if ($null -ne $besitzer -and $besitzer -ne $Name) { throw "Ein anderer Container heisst schon «$container». Bitte zuerst umbenennen." }
    }
}

function Start-Flow([string]$Image) {
    $env:FLOW_IMAGE = $Image
    & docker compose up -d --no-build --force-recreate --wait --wait-timeout 240 | Out-Host
    return $LASTEXITCODE -eq 0
}

function Publish-Flow {
    $env:APP_BUILD = Get-Ausgabe 'git' @('rev-parse', 'HEAD')
    # Laufendes Image merken, damit ein misslungenes Update zurück kann
    $laufend = Get-Ausgabe 'docker' @('container', 'inspect', '-f', '{{.Image}}', $Name)
    if ($laufend) { [void](Get-Ausgabe 'docker' @('tag', $laufend, $script:Vorher)) }

    Write-Schritt "Image $($script:Neu) bauen (beim ersten Mal einige Minuten)"
    Invoke-Programm 'docker' @('build', '--build-arg', "APP_BUILD=$($env:APP_BUILD)", '-t', $script:Neu, '..') 'Das Image lässt sich nicht bauen. Der bisherige Stand läuft weiter.'

    Write-Schritt 'Container ersetzen (sichert zuerst die Datenbank)'
    if (Start-Flow $script:Neu) { return }
    & docker logs --tail 60 $Name | Out-Host
    if (-not $laufend) { throw 'Der Container startet nicht. Meldungen stehen oben.' }
    Write-Schritt 'Zurück auf den vorherigen Stand'
    if (-not (Start-Flow $script:Vorher)) { throw "Auch der vorherige Stand startet nicht. Meldungen: docker logs $Name" }
    throw 'Der neue Stand startet nicht, der vorherige läuft wieder. Meldungen stehen oben; die Sicherung liegt im Volume unter storage/app/backups.'
}

# Erstes Konto und Beispiele, solange es noch kein Konto gibt
function Initialize-Konto {
    if ((Get-Ausgabe 'docker' @('exec', '-u', 'www-data', $Name, 'php', 'artisan', 'flow:konten')) -ne '0') { return }
    Write-Schritt 'Erstes Konto anlegen (Administration)'
    $mail = (Read-Host 'E-Mail (leer = später)').Trim()
    if ($mail) {
        $anzeige = (Read-Host 'Name').Trim()
        if (-not (Invoke-Artisan @('flow:konto-anlegen', $mail, "--name=$anzeige", '--rolle=admin', '--funktionen=SV,SL,ICT'))) { Write-Host 'Das Konto ist nicht angelegt. Das Script nochmals starten.' -ForegroundColor Yellow }
    }
    if (Read-Ja 'Beispielabläufe mit erfundenen Angaben anlegen?') {
        [void](Invoke-Artisan @('flow:demo'))
    }
}

$start = Get-Location
$ende = 0
try {
    Assert-Voraussetzung
    Initialize-Klon (Get-KlonOrdner)
    if (-not $OhneMerge -and $Zweig -eq 'main') {
        Write-Schritt 'Pull Request mergen'
        Merge-PullRequest
    }
    Update-Klon
    Set-Location 'docker'
    Initialize-Einstellung
    Assert-NameFrei
    Publish-Flow
    Initialize-Konto
    $port = "$(Get-Ausgabe 'docker' @('compose', 'port', 'app', '80'))" -replace '^.*:', ''
    Write-Schritt "Fertig: EduKSX-Flow läuft auf http://localhost:$port"
} catch {
    Write-Host "`nAbbruch: $($_.Exception.Message)" -ForegroundColor Red
    $ende = 1
} finally {
    Remove-Item Env:FLOW_IMAGE, Env:APP_BUILD -ErrorAction SilentlyContinue
    Set-Location $start
}
exit $ende
