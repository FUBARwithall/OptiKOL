param(
    [string]$BaseUrl = "http://127.0.0.1:8000",
    [switch]$SkipLive
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $ProjectRoot

$summary = [ordered]@{}

function Run-Step($name, [scriptblock]$action) {
    Write-Host "`n==========================================" -ForegroundColor Cyan
    Write-Host " [$name]" -ForegroundColor Cyan
    Write-Host "==========================================" -ForegroundColor Cyan
    & $action
    if ($LASTEXITCODE -ne 0) {
        $summary[$name] = "FAILED (exit $LASTEXITCODE)"
        throw "Step '$name' failed with exit code $LASTEXITCODE"
    }
    $summary[$name] = "PASSED"
}

try {
    Run-Step "1. Unit Testing (Pest Unit Suite)" {
        php artisan test --testsuite=Unit
    }

    Run-Step "2. API / Integration & Regression Testing (Pest Feature Suite)" {
        php artisan test --testsuite=Feature
    }

    if (-not $SkipLive) {
        $env:BASE_URL = $BaseUrl

        Run-Step "3. UI Testing (Playwright Browser Smoke)" {
            node tests/e2e/ui-smoke.mjs
        }

        Run-Step "4. Performance / Load Testing" {
            node tests/load/load-test.mjs
        }
    } else {
        $summary["3. UI Testing (Playwright Browser Smoke)"] = "SKIPPED (-SkipLive)"
        $summary["4. Performance / Load Testing"] = "SKIPPED (-SkipLive)"
    }

    Write-Host "`n==========================================" -ForegroundColor Green
    Write-Host " FINAL QA SCORECARD" -ForegroundColor Green
    Write-Host "==========================================" -ForegroundColor Green
    foreach ($k in $summary.Keys) {
        Write-Host (" - {0}: {1}" -f $k, $summary[$k])
    }
} finally {
    Pop-Location
}
