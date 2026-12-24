@echo off
rem EduKSX-Flow mergen, auschecken und im eigenen Docker ausrollen. Doppelklick genuegt.
setlocal EnableDelayedExpansion
rem Eine Zeile: Das Script aktualisiert beim Auschecken auch diese Datei
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0flow-aktualisieren.ps1" %* & set "ENDE=!errorlevel!" & pause & exit /b !ENDE!
