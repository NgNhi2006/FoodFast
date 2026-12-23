$ErrorActionPreference='Stop'
$project=Split-Path $PSScriptRoot -Parent
$sourceRoot=Join-Path $PSScriptRoot 'font-sources'
$fontRoot=Join-Path $project 'public/fonts/bep-som'
New-Item -ItemType Directory -Path $sourceRoot,$fontRoot -Force | Out-Null
foreach($filename in @('BeVietnamPro-Regular.ttf','BeVietnamPro-Medium.ttf','BeVietnamPro-SemiBold.ttf','BeVietnamPro-Bold.ttf')){
 Invoke-WebRequest -Uri ('https://raw.githubusercontent.com/google/fonts/main/ofl/bevietnampro/'+$filename) -OutFile (Join-Path $sourceRoot $filename)
}
Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/google/fonts/main/ofl/notoserifdisplay/NotoSerifDisplay%5Bwdth,wght%5D.ttf' -OutFile (Join-Path $sourceRoot 'NotoSerifDisplay.ttf')
Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/google/fonts/main/ofl/notoserifdisplay/NotoSerifDisplay-Italic%5Bwdth,wght%5D.ttf' -OutFile (Join-Path $sourceRoot 'NotoSerifDisplay-Italic.ttf')
Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/google/fonts/main/ofl/bevietnampro/OFL.txt' -OutFile (Join-Path $fontRoot 'be-vietnam-pro-OFL.txt')
Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/google/fonts/main/ofl/notoserifdisplay/OFL.txt' -OutFile (Join-Path $fontRoot 'noto-serif-display-OFL.txt')
python (Join-Path $PSScriptRoot 'build-bep-som-fonts.py')
if($LASTEXITCODE -ne 0){throw 'Font build failed'}
