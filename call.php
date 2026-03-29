<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$call_id  = (int)($_GET['call_id'] ?? 0);
$callee   = (int)($_GET['callee_id'] ?? 0);
$type     = $_GET['type'] ?? 'audio';
$is_caller = (bool)($_GET['is_caller'] ?? 0);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Space Chat — <?= $type === 'video' ? 'Video' : 'Audio' ?> Call</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; flex-direction: column; }
        .call-page { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 30px; height: 100vh; width: 100vw; position: relative; }
        .videos-wrap { display: flex; gap: 20px; align-items: center; justify-content: center; flex: 1; width: 100%; }
        #remoteVideo { width: 70%; max-width: 800px; border-radius: 20px; background: rgba(0,0,0,0.4); border: 1px solid var(--glass-border); }
        #localVideo  { width: 200px; border-radius: 12px; position: absolute; bottom: 120px; right: 30px; border: 2px solid var(--primary); }
        .audio-call-visuals { display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .call-avatar { width: 140px; height: 140px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 5rem; border: 2px solid var(--primary); animation: callPulse 2s infinite; }
        @keyframes callPulse { 0%,100% { box-shadow: 0 0 0 0 rgba(0,240,255,0.4); } 50% { box-shadow: 0 0 0 30px rgba(0,240,255,0); } }
        .call-status { font-size: 1.1rem; color: var(--text-muted); }
        .call-controls { display: flex; gap: 20px; padding: 20px; }
        .call-controls .btn-icon { width: 60px; height: 60px; font-size: 1.5rem; }
        .btn-end-call { background: #ff0055 !important; border-color: #ff0055 !important; box-shadow: 0 0 20px rgba(255,0,85,0.5) !important; }
        #callTimer  { font-size: 2rem; font-weight: 600; letter-spacing: 2px; }
        #statusText { font-size: 1rem; color: var(--text-muted); }
    </style>
</head>
<body>
<div class="bg-orb orb-1"></div>
<div class="bg-orb orb-2"></div>

<div class="call-page glass-panel" style="border-radius:0; border:none;">

    <?php if($type === 'video'): ?>
    <div class="videos-wrap">
        <video id="remoteVideo" autoplay playsinline></video>
        <video id="localVideo"  autoplay playsinline muted></video>
    </div>
    <?php else: ?>
    <div class="audio-call-visuals">
        <div class="call-avatar"><i class="ph ph-user-circle" id="callPartnerIcon"></i></div>
        <h2 id="callPartnerName">Connecting...</h2>
        <div id="callTimer">00:00</div>
        <div id="statusText">Establishing secure channel...</div>
    </div>
    <?php endif; ?>

    <div class="call-controls glass-panel" style="border-radius: 50px;">
        <button class="btn-icon" id="muteBtn"      title="Mute"><i class="ph ph-microphone"></i></button>
        <?php if($type === 'video'): ?>
        <button class="btn-icon" id="camBtn"       title="Camera"><i class="ph ph-video-camera"></i></button>
        <?php endif; ?>
        <button class="btn-icon" id="speakerBtn"   title="Speaker"><i class="ph ph-speaker-high"></i></button>
        <button class="btn-icon btn-end-call" id="endBtn" title="End"><i class="ph ph-phone-disconnect"></i></button>
    </div>
</div>

<script>
const CALL_ID    = <?= $call_id ?>;
const CALLEE_ID  = <?= $callee ?>;
const IS_CALLER  = <?= $is_caller ? 'true' : 'false' ?>;
const CALL_TYPE  = '<?= $type ?>';
</script>
<script src="assets/js/call.js"></script>
</body>
</html>
