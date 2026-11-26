$ErrorActionPreference = 'Stop'

Set-Location $PSScriptRoot
if (-not (Test-Path 'node_modules')) {
    Write-Host 'Installing mobile dependencies...' -ForegroundColor Cyan
    npm install
    if ($LASTEXITCODE -ne 0) {
        throw 'Dependency installation failed.'
    }
}
Write-Host 'Connect your phone to the same Wi-Fi, then scan the QR code with Expo Go.' -ForegroundColor Green
npx expo start --go --lan
