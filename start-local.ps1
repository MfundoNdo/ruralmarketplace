$projectRoot = $PSScriptRoot
$php = 'C:\xampp\php\php.exe'
$uploadTemp = Join-Path $projectRoot 'storage\tmp'

if (-not (Test-Path -LiteralPath $uploadTemp)) {
    New-Item -ItemType Directory -Path $uploadTemp | Out-Null
}

& $php `
    -d "upload_tmp_dir=$uploadTemp" `
    -d "sys_temp_dir=$uploadTemp" `
    -S 127.0.0.1:4350 `
    -t $projectRoot
