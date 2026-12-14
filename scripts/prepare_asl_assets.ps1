# buna bet (CafeSign) - ASL Alphabet Asset Preparation Script
# Selects the sharpest, best-centered hand image per letter (A-Z) from Synthetic ASL Alphabet,
# exports normalized 128x128 thumbnails, 512x512 detail images, manifest.json, and a contact sheet.

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$datasetDir = 'c:\Users\algha\Desktop\STCS\Synthetic ASL Alphabet\Test_Alphabet'
$rootDir    = Split-Path -Parent $PSScriptRoot
$thumbDir   = Join-Path $rootDir 'public\images\asl\thumb'
$largeDir   = Join-Path $rootDir 'public\images\asl\large'
$manifestPath = Join-Path $rootDir 'public\images\asl\manifest.json'
$contactPath  = Join-Path $PSScriptRoot 'asl_contact_sheet.png'

New-Item -ItemType Directory -Force -Path $thumbDir, $largeDir | Out-Null

$jpgCodec = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }

function Save-Jpeg($bitmap, $path, $quality) {
    $encParams = New-Object System.Drawing.Imaging.EncoderParameters(1)
    $encParams.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter([System.Drawing.Imaging.Encoder]::Quality, [long]$quality)
    $bitmap.Save($path, $jpgCodec, $encParams)
}

function Resize-Square($srcBmp, $size) {
    $side = [Math]::Min($srcBmp.Width, $srcBmp.Height)
    $sx = [int][Math]::Floor(($srcBmp.Width - $side) / 2)
    $sy = [int][Math]::Floor(($srcBmp.Height - $side) / 2)
    $dst = New-Object System.Drawing.Bitmap($size, $size)
    $g = [System.Drawing.Graphics]::FromImage($dst)
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
    $g.DrawImage($srcBmp, (New-Object System.Drawing.Rectangle(0, 0, $size, $size)), (New-Object System.Drawing.Rectangle($sx, $sy, $side, $side)), [System.Drawing.GraphicsUnit]::Pixel)
    $g.Dispose()
    return $dst
}

function Score-Candidate($filePath) {
    $bmp = [System.Drawing.Bitmap]::FromFile($filePath)
    try {
        # Evaluate center contrast/sharpness & mid-tone brightness (prefer clean well-lit centered hands)
        $w = $bmp.Width; $h = $bmp.Height
        $x0 = [int]($w * 0.2); $x1 = [int]($w * 0.8)
        $y0 = [int]($h * 0.2); $y1 = [int]($h * 0.8)
        $step = 16
        $gradSum = 0.0; $brightSum = 0.0; $cnt = 0
        for ($y = $y0; $y -lt $y1 - $step; $y += $step) {
            for ($x = $x0; $x -lt $x1 - $step; $x += $step) {
                $p1 = $bmp.GetPixel($x, $y)
                $p2 = $bmp.GetPixel($x + $step, $y)
                $p3 = $bmp.GetPixel($x, $y + $step)
                $l1 = 0.299 * $p1.R + 0.587 * $p1.G + 0.114 * $p1.B
                $l2 = 0.299 * $p2.R + 0.587 * $p2.G + 0.114 * $p2.B
                $l3 = 0.299 * $p3.R + 0.587 * $p3.G + 0.114 * $p3.B
                $gradSum += [Math]::Abs($l1 - $l2) + [Math]::Abs($l1 - $l3)
                $brightSum += $l1
                $cnt++
            }
        }
        $avgBright = $brightSum / [Math]::Max(1, $cnt)
        $avgGrad = $gradSum / [Math]::Max(1, $cnt)
        # Prefer brightness around 140-195 (not too dark, not blown out) + crisp edges
        $brightPenalty = [Math]::Abs($avgBright - 165) * 0.45
        return $avgGrad - $brightPenalty
    } finally {
        $bmp.Dispose()
    }
}

$manifest = [ordered]@{
    source = 'Synthetic ASL Alphabet'
    letters = [ordered]@{}
}

$letters = [char[]](65..90) | ForEach-Object { [string]$_ }
$thumbTotalBytes = 0

# Contact sheet 6 cols x 5 rows (140px cell)
$cols = 6; $rows = 5; $cell = 140
$sheet = New-Object System.Drawing.Bitmap(($cols * $cell), ($rows * $cell))
$sg = [System.Drawing.Graphics]::FromImage($sheet)
$sg.Clear([System.Drawing.Color]::FromArgb(251, 246, 239))
$font = New-Object System.Drawing.Font('Arial', 13, [System.Drawing.FontStyle]::Bold)
$brushBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(181, 83, 43))
$brushFg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)

$idx = 0
foreach ($ch in $letters) {
    $clsDir = Join-Path $datasetDir $ch
    $candidates = Get-ChildItem -Path $clsDir -File | Sort-Object Name | Select-Object -First 12
    $bestFile = $candidates[0].FullName
    $bestScore = -999999.0

    foreach ($c in $candidates) {
        $sc = Score-Candidate $c.FullName
        if ($sc -gt $bestScore) {
            $bestScore = $sc
            $bestFile = $c.FullName
        }
    }

    $src = [System.Drawing.Bitmap]::FromFile($bestFile)
    $bmpThumb = Resize-Square $src 128
    $bmpLarge = Resize-Square $src 512

    $thumbFile = Join-Path $thumbDir "$ch.jpg"
    $largeFile = Join-Path $largeDir "$ch.jpg"
    Save-Jpeg $bmpThumb $thumbFile 82
    Save-Jpeg $bmpLarge $largeFile 84

    $thumbTotalBytes += (Get-Item $thumbFile).Length

    # Draw on contact sheet
    $col = $idx % $cols
    $row = [int][Math]::Floor($idx / $cols)
    $dx = $col * $cell + 6
    $dy = $row * $cell + 6
    $sg.DrawImage($bmpThumb, $dx, $dy, 128, 128)
    $sg.FillRectangle($brushBg, $dx + 4, $dy + 4, 26, 24)
    $sg.DrawString($ch, $font, $brushFg, $dx + 9, $dy + 6)

    $manifest.letters[$ch] = [ordered]@{
        thumb = "public/images/asl/thumb/$ch.jpg"
        large = "public/images/asl/large/$ch.jpg"
        moves = ($ch -eq 'J' -or $ch -eq 'Z')
    }

    $bmpThumb.Dispose()
    $bmpLarge.Dispose()
    $src.Dispose()
    $idx++
}

$sheet.Save($contactPath, [System.Drawing.Imaging.ImageFormat]::Png)
$sg.Dispose(); $sheet.Dispose(); $font.Dispose(); $brushBg.Dispose(); $brushFg.Dispose()

$manifest | ConvertTo-Json -Depth 4 | Set-Content -Path $manifestPath -Encoding UTF8
Write-Output ("Done! Generated 26 thumbnails ({0:N1} KB total), 26 large images, manifest.json, and contact sheet." -f ($thumbTotalBytes / 1024))
