# Space Chat Deployment Automation Script
# This script automates the file transfer from Windows to your AWS Ubuntu Server.

# 0. Force the script to run in its own folder
Set-Location -Path $PSScriptRoot

$IP   = '16.170.249.212'
$USER = 'admin'
$PATH = '/var/www/PHP/space_chat/'

Write-Host '[*] Searching for AWS Key...' -ForegroundColor Cyan

$Key = Get-ChildItem -Path . -Filter *.pem | Select-Object -ExpandProperty FullName -First 1
if (-not $Key) {
    $Key = Get-ChildItem -Path "$HOME\Downloads" -Filter *.pem | Select-Object -ExpandProperty FullName -First 1
}

if (-not $Key) {
    Write-Host '[!] ERROR: No .pem key found. Please put your key in this folder.' -ForegroundColor Red
    pause
    exit
}

Write-Host "[*] Using Key: $Key" -ForegroundColor Cyan
Write-Host '[*] Fixing permissions...' -ForegroundColor Yellow
icacls "$Key" /inheritance:r | Out-Null
icacls "$Key" /grant:r "$($env:USERNAME):(R)" | Out-Null

Write-Host '[*] Starting Upload...' -ForegroundColor Green
& scp -r -i "$Key" * "$($USER)@$($IP):$($PATH)"

if ($LASTEXITCODE -eq 0) {
    Write-Host ' '
    Write-Host '[✓] MISSION COMPLETE!' -ForegroundColor Green
    Write-Host "App URL: http://$IP:8080" -ForegroundColor Cyan
} else {
    Write-Host ' '
    Write-Host '[!] UPLOAD FAILED.' -ForegroundColor Red
}

pause
