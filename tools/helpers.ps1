$script:utf8 = New-Object System.Text.UTF8Encoding($false)
$script:bak = Join-Path $PWD.Path ('storage\bak-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
New-Item -ItemType Directory -Force -Path $script:bak | Out-Null

function global:Save-File([string]$Path, [string]$Content) {
    $full = Join-Path $PWD.Path $Path
    New-Item -ItemType Directory -Force -Path (Split-Path $full) | Out-Null
    if (Test-Path $full) {
        Copy-Item $full (Join-Path $script:bak ($Path -replace '[\\/]', '__')) -Force
    }
    $text = ($Content -replace "`r`n", "`n").TrimEnd("`n") -replace "`n", "`r`n"
    [System.IO.File]::WriteAllText($full, $text + "`r`n", $script:utf8)
    "ok  $Path"
}

function global:Edit-File([string]$Path, [array]$Edits) {
    $full = Join-Path $PWD.Path $Path
    if (-not (Test-Path $full)) { throw "GAGAL ${Path}: file tidak ada." }
    $text = [System.IO.File]::ReadAllText($full)
    $crlf = $text.Contains("`r`n")
    $lines = [System.Collections.Generic.List[string]]::new()
    $lines.AddRange([string[]]($text -replace "`r`n", "`n" -split "`n"))
    $n = 0
    foreach ($e in $Edits) {
        $old = @(($e.Old -replace "`r`n", "`n").Trim("`n") -split "`n" | ForEach-Object { $_.Trim() })
        $new = @(($e.New -replace "`r`n", "`n").Trim("`n") -split "`n")
        $hits = @()
        for ($i = 0; $i -le $lines.Count - $old.Count; $i++) {
            $ok = $true
            for ($j = 0; $j -lt $old.Count; $j++) {
                if ($lines[$i + $j].Trim() -ne $old[$j]) { $ok = $false; break }
            }
            if ($ok) { $hits += $i }
        }
        if ($hits.Count -ne 1) {
            throw "GAGAL ${Path}: teks lama ditemukan $($hits.Count)x (harus tepat 1x). File TIDAK diubah.`n--- Old (baris pertama) ---`n$($old[0])"
        }
        $lines.RemoveRange($hits[0], $old.Count)
        $lines.InsertRange($hits[0], [string[]]$new)
        $n++
    }
    Copy-Item $full (Join-Path $script:bak ($Path -replace '[\\/]', '__')) -Force
    $eol = if ($crlf) { "`r`n" } else { "`n" }
    [System.IO.File]::WriteAllText($full, ($lines -join $eol), $script:utf8)
    "ok  $Path ($n perubahan)"
}
