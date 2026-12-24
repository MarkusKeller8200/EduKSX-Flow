# Nachweis ISMS – Modul `flow`

Für das ISMS der Schule (Leitfaden Informationssicherheit in Volksschulen). Arbeitshilfe, keine Rechtsberatung; durch eine
Fachperson **noch nicht geprüft**.

Stand: 2026-12-24 · Modulversion: 0.1.0 (Entwicklung) · Höchste Stufe Kanton ZH: vertraulich

| Anforderung | Erfüllt durch das Modul | Erfüllt durch den Betrieb | Aufgabe der Schule | Status |
| --- | --- | --- | --- | --- |
| Zugriffsschutz | Rechte nach [ROLLEN-RECHTE](ROLLEN-RECHTE.md) und nach Funktion, Passkey oder zweiter Faktor für alle Konten | HTTPS, Zugang zum Server | Funktionen zuweisen, Austritte sperren | Im Test |
| Protokollierung | Journal, Aufrufprotokoll, Sicherheitsprotokoll, Änderungen je Feld | Aufbewahrung der Containerprotokolle | Protokolle regelmässig ansehen | Im Test |
| Datensicherung | Kopie täglich und vor jedem Update (SQLite), Wiederherstellung getestet | verschlüsselte Sicherung ausserhalb des Servers, Wiederherstellung testen | – | Offen |
| Löschung und Archiv | tägliche Löschung nach Frist, auch gesperrter Konten | Löschregister | Akten vor Ablauf der Frist übernehmen | Offen |
| Verfügbarkeit | `/up` und `/health`, Rückkehr zum vorherigen Stand | Überwachung | Ablauf ohne Flow festlegen | Offen |
| Schwachstellen | tägliche Prüfung der Abhängigkeiten, CodeQL | Updates einspielen | – | Im Test |
| Datenschutzvorfall | Zugriffe nachvollziehbar, Konten sofort sperrbar | Meldeweg | Vorlage «Datenschutzvorfall» übernehmen und anpassen | Offen |
