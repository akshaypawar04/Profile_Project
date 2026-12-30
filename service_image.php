<?php
require_once __DIR__ . '/app/service_catalogue.php';

$code = trim((string)($_GET['code'] ?? ''));
$service = ce_service_info($code);
if (!$service || (!empty($service['image']) && is_file(__DIR__ . '/images/' . $service['image']))) {
    http_response_code(404);
    exit;
}

$name = htmlspecialchars($service['name'], ENT_QUOTES | ENT_XML1, 'UTF-8');
$category = $service['category'];
$index = (int)substr($code, -2);
$backgrounds = ['#493b2e', '#513a30', '#34443e', '#4b412d', '#404633'];
$background = $backgrounds[($index - 1) % count($backgrounds)];
$icon = '';
if ($category === 'CATERING') {
    $foodIcons = [
        1 => '<circle cx="600" cy="360" r="190" fill="#fff9ef"/><circle cx="600" cy="360" r="142" fill="#e8dfd0"/><ellipse cx="600" cy="350" rx="68" ry="48" fill="#d28b3b"/><circle cx="500" cy="310" r="29" fill="#759254"/><circle cx="700" cy="310" r="29" fill="#bc5646"/><circle cx="500" cy="420" r="29" fill="#d9aa55"/><circle cx="700" cy="420" r="29" fill="#6d8a54"/>',
        2 => '<path d="M390 330q210-170 420 0l-55 170q-155 110-310 0z" fill="#fff9ef"/><ellipse cx="600" cy="345" rx="175" ry="78" fill="#b95b3c"/><circle cx="520" cy="330" r="28" fill="#e3bf6f"/><circle cx="610" cy="370" r="30" fill="#f4df9b"/><circle cx="700" cy="325" r="24" fill="#739254"/><path d="M420 525q180 80 360 0" fill="none" stroke="#e8dfd0" stroke-width="25" stroke-linecap="round"/>',
        3 => '<ellipse cx="600" cy="365" rx="260" ry="130" fill="#fff9ef"/><path d="M400 390q40-190 270-120 100 35 128 120z" fill="#d9a347"/><circle cx="435" cy="500" r="48" fill="#fff"/><circle cx="570" cy="510" r="48" fill="#759254"/><circle cx="720" cy="500" r="48" fill="#bc5646"/>',
        4 => '<circle cx="600" cy="360" r="185" fill="#fff9ef"/><circle cx="600" cy="360" r="126" fill="#e7dfd2"/><circle cx="535" cy="315" r="43" fill="#c78342"/><circle cx="650" cy="310" r="38" fill="#789050"/><circle cx="565" cy="415" r="35" fill="#bc5646"/><circle cx="680" cy="410" r="32" fill="#d4ac61"/><path d="M465 250l-60-45M735 250l60-45" stroke="#d9a347" stroke-width="23" stroke-linecap="round"/>',
        5 => '<ellipse cx="600" cy="420" rx="250" ry="118" fill="#fff9ef"/><circle cx="500" cy="365" r="54" fill="#d9a347"/><circle cx="600" cy="330" r="56" fill="#d9a347"/><circle cx="700" cy="365" r="54" fill="#d9a347"/><ellipse cx="600" cy="450" rx="72" ry="42" fill="#b95839"/><path d="M520 490q80 45 160 0" fill="none" stroke="#759254" stroke-width="18"/>',
        6 => '<circle cx="600" cy="360" r="180" fill="#fff9ef"/><ellipse cx="600" cy="375" rx="140" ry="92" fill="#79a35c"/><circle cx="520" cy="350" r="34" fill="#d04f42"/><circle cx="600" cy="315" r="30" fill="#e5c658"/><circle cx="680" cy="355" r="34" fill="#d04f42"/><path d="M505 420q95-80 190 0" fill="none" stroke="#f4efe2" stroke-width="20"/><path d="M600 205q-85 80 0 115 85-35 0-115" fill="#6f9254"/>',
        7 => '<ellipse cx="600" cy="390" rx="180" ry="120" fill="#fff9ef"/><path d="M515 360q60-90 155-35l47 58-53 78-99-15-54-47z" fill="#b95b3c"/><path d="M703 362l95-60 25 30-80 85" fill="#e6d5b6"/><path d="M450 290l-60-70M470 285l-25-85M785 475l50 65" stroke="#789050" stroke-width="22" stroke-linecap="round"/>',
        8 => '<path d="M390 345q210-175 420 0l-45 145q-165 95-330 0z" fill="#fff9ef"/><ellipse cx="600" cy="345" rx="170" ry="64" fill="#d6a458"/><path d="M485 340q70-65 140 0t140 0M490 365q70-65 140 0t140 0" fill="none" stroke="#b9573f" stroke-width="18"/><path d="M465 210l270 160M520 195l270 160" stroke="#e8dfd0" stroke-width="14" stroke-linecap="round"/>',
        9 => '<circle cx="600" cy="360" r="180" fill="#fff9ef"/><circle cx="600" cy="360" r="125" fill="#e7dfd2"/><path d="M505 360q45-105 115-45 70 58-5 112-65 48-100-17-28-52 42-72 68-20 92 44" fill="none" stroke="#d9a347" stroke-width="30" stroke-linecap="round"/><circle cx="520" cy="300" r="18" fill="#bc5646"/><circle cx="685" cy="430" r="18" fill="#759254"/>',
        10 => '<circle cx="500" cy="335" r="48" fill="#d9a347"/><circle cx="600" cy="300" r="48" fill="#d9a347"/><circle cx="700" cy="335" r="48" fill="#d9a347"/><circle cx="540" cy="435" r="48" fill="#d9a347"/><circle cx="660" cy="435" r="48" fill="#d9a347"/><path d="M450 520h300l-35 45H485z" fill="#fff9ef"/><circle cx="500" cy="335" r="12" fill="#759254"/><circle cx="600" cy="300" r="12" fill="#bc5646"/><circle cx="700" cy="335" r="12" fill="#759254"/>',
        11 => '<path d="M390 400q210-165 420 0l-50 120H440z" fill="#293943"/><ellipse cx="600" cy="392" rx="185" ry="74" fill="#d9a347"/><circle cx="520" cy="378" r="24" fill="#bc5646"/><circle cx="610" cy="415" r="25" fill="#759254"/><circle cx="690" cy="375" r="22" fill="#bc5646"/><path d="M525 245q-45-45 0-90M610 245q-45-45 0-90M695 245q-45-45 0-90" fill="none" stroke="#fff9ef" stroke-width="16" stroke-linecap="round"/>',
        12 => '<path d="M455 390h290l-35 150q-110 85-220 0z" fill="#fff9ef"/><circle cx="520" cy="345" r="72" fill="#d9879d"/><circle cx="620" cy="320" r="78" fill="#e9c66d"/><circle cx="685" cy="370" r="58" fill="#83a66b"/><path d="M500 545l35 85h130l35-85" fill="#d9a347"/><circle cx="600" cy="250" r="14" fill="#bc5646"/>',
        13 => '<rect x="380" y="300" width="440" height="205" rx="30" fill="#fff9ef"/><path d="M420 320h360v75H420zM420 415h360v70H420z" fill="#e8dfd0"/><ellipse cx="510" cy="355" rx="65" ry="28" fill="#b95839"/><ellipse cx="690" cy="355" rx="65" ry="28" fill="#759254"/><ellipse cx="510" cy="450" rx="65" ry="25" fill="#d9a347"/><ellipse cx="690" cy="450" rx="65" ry="25" fill="#bc5646"/><path d="M450 250h300" stroke="#fff9ef" stroke-width="20" stroke-linecap="round"/>',
        14 => '<path d="M430 335q0-140 170-140t170 140v190H430z" fill="#fff9ef"/><ellipse cx="600" cy="340" rx="152" ry="70" fill="#8b583c"/><path d="M500 350q100-65 200 0" fill="none" stroke="#d9a347" stroke-width="20"/><circle cx="470" cy="520" r="35" fill="#e3c76b"/><circle cx="730" cy="520" r="35" fill="#e3c76b"/><path d="M515 550h170" stroke="#fff9ef" stroke-width="22" stroke-linecap="round"/>',
        15 => '<circle cx="600" cy="360" r="185" fill="#fff9ef"/><circle cx="600" cy="360" r="128" fill="#e8dfd0"/><path d="M600 232a128 128 0 0 1 128 128H600z" fill="#bc5646"/><path d="M728 360a128 128 0 0 1-128 128V360z" fill="#759254"/><path d="M600 488a128 128 0 0 1-128-128h128z" fill="#d9a347"/><path d="M472 360a128 128 0 0 1 128-128v128z" fill="#6a8390"/>',
    ];
    $icon = $foodIcons[$index] ?? $foodIcons[1];
} elseif ($category === 'PHOTOGRAPHY') {
    $icon = '<rect x="370" y="245" width="460" height="270" rx="38" fill="#fff9ef"/><path d="M455 245l44-58h202l44 58" fill="#e8dfd0"/><circle cx="600" cy="380" r="105" fill="#5f7480"/><circle cx="600" cy="380" r="62" fill="#d8b66b"/><circle cx="740" cy="300" r="18" fill="#cf8065"/>';
} else {
    $icons = [
        'CE-ADDITIONAL-01' => '<rect x="360" y="245" width="480" height="290" rx="28" fill="#fff9ef"/><circle cx="490" cy="385" r="90" fill="#293943"/><circle cx="490" cy="385" r="35" fill="#d8b66b"/><circle cx="710" cy="385" r="90" fill="#293943"/><circle cx="710" cy="385" r="35" fill="#d8b66b"/><path d="M510 560h180M600 535v70" stroke="#fff9ef" stroke-width="24" stroke-linecap="round"/><path d="M420 200q45-55 90 0M690 200q45-55 90 0" fill="none" stroke="#fff9ef" stroke-width="20" stroke-linecap="round"/>',
        'CE-ADDITIONAL-02' => '<rect x="390" y="245" width="180" height="320" rx="24" fill="#fff9ef"/><circle cx="480" cy="355" r="44" fill="#5f7480"/><circle cx="480" cy="480" r="26" fill="#d8b66b"/><rect x="630" y="305" width="180" height="260" rx="24" fill="#fff9ef"/><circle cx="720" cy="400" r="42" fill="#5f7480"/><path d="M850 355q90 65 0 130M885 310q150 110 0 220" fill="none" stroke="#fff9ef" stroke-width="24" stroke-linecap="round"/>',
        'CE-ADDITIONAL-04' => '<rect x="300" y="210" width="600" height="340" rx="18" fill="#263640" stroke="#fff9ef" stroke-width="18"/><path d="M440 600h320M600 550v50" stroke="#fff9ef" stroke-width="24" stroke-linecap="round"/>',
        'CE-ADDITIONAL-10' => '<path d="M500 230a100 100 0 0 1 200 0v130a100 100 0 0 1-200 0z" fill="#fff9ef"/><path d="M420 350v42a180 180 0 0 0 360 0v-42M600 572v90M500 662h200" fill="none" stroke="#fff9ef" stroke-width="32" stroke-linecap="round"/>',
        'CE-ADDITIONAL-11' => '<path d="M420 430v-70a180 180 0 0 1 360 0v70M420 430h-54v115h118V430zM780 430h54v115H716V430z" fill="#fff9ef"/><path d="M600 290v180l120 70" fill="none" stroke="#d8b66b" stroke-width="28" stroke-linecap="round" stroke-linejoin="round"/>',
        'CE-ADDITIONAL-12' => '<path d="M360 540q-70-90 0-180t0-180M600 540q-70-90 0-180t0-180M840 540q-70-90 0-180t0-180" fill="none" stroke="#fff9ef" stroke-width="34" stroke-linecap="round"/>',
        'CE-ADDITIONAL-14' => '<path d="M330 435l60-125h360l100 125 70 35v115H300V470z" fill="#fff9ef"/><circle cx="430" cy="595" r="54" fill="#25323b"/><circle cx="790" cy="595" r="54" fill="#25323b"/><path d="M440 430h340" stroke="#d8b66b" stroke-width="24"/>',
        'CE-ADDITIONAL-15' => '<rect x="360" y="205" width="480" height="370" rx="24" fill="#fff9ef"/><path d="M420 300h360M420 365h280M420 430h320" stroke="#d8b66b" stroke-width="22" stroke-linecap="round"/><path d="M690 520l120-145 55 48-120 145-70 22z" fill="#c77b64"/>',
    ];
    $icon = $icons[$code] ?? '<rect x="390" y="230" width="420" height="300" rx="35" fill="#fff9ef"/><path d="M470 380h260M600 290v180" stroke="#d8b66b" stroke-width="28" stroke-linecap="round"/>';
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 900" role="img" aria-label="<?=$name?> illustration">
  <defs>
    <radialGradient id="bg" r="72%">
      <stop stop-color="<?=$background?>"/>
      <stop offset="1" stop-color="#191a1b"/>
    </radialGradient>
  </defs>
  <rect width="1200" height="900" fill="url(#bg)"/>
  <g stroke="#e8c488" stroke-width="2" fill="none" opacity=".55">
    <circle cx="600" cy="450" r="265"/>
    <circle cx="600" cy="450" r="280" stroke-dasharray="2 11"/>
    <path d="M0 450H270m660 0h270M287 450l10-10 10 10-10 10ZM913 450l-10-10-10 10 10 10Z"/>
  </g>
  <g transform="translate(120 145) scale(.8)"><?=$icon?></g>
</svg>
