// call.js — WebRTC Call Logic for Space Chat

const STUN_SERVERS = [{ urls: 'stun:stun.l.google.com:19302' }, { urls: 'stun:stun1.l.google.com:19302' }];

let pc         = null;
let localStream = null;
let callTimer  = null;
let seconds    = 0;
let muted      = false;
let camOff     = false;

async function init() {
    try {
        const constraints = CALL_TYPE === 'video'
            ? { audio: true, video: true }
            : { audio: true };

        localStream = await navigator.mediaDevices.getUserMedia(constraints);

        if (CALL_TYPE === 'video') {
            document.getElementById('localVideo').srcObject = localStream;
        }

        pc = new RTCPeerConnection({ iceServers: STUN_SERVERS });

        localStream.getTracks().forEach(t => pc.addTrack(t, localStream));

        pc.onicecandidate = async e => {
            if (e.candidate) {
                await fetch('api.php?action=send_candidate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ call_id: CALL_ID, candidate: e.candidate })
                });
            }
        };

        pc.ontrack = e => {
            const remote = document.getElementById('remoteVideo');
            if (remote) remote.srcObject = e.streams[0];
        };

        if (IS_CALLER) {
            const offer = await pc.createOffer({ offerToReceiveAudio: true, offerToReceiveVideo: CALL_TYPE === 'video' });
            await pc.setLocalDescription(offer);
            await fetch('api.php?action=initiate_call', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ callee_id: CALLEE_ID, type: CALL_TYPE, offer: pc.localDescription, call_id: CALL_ID })
            });
        }

        pollSignaling();
    } catch(err) {
        document.getElementById('statusText').textContent = 'Could not access microphone/camera: ' + err.message;
    }
}

async function pollSignaling() {
    const poll = setInterval(async () => {
        const res  = await fetch(`api.php?action=get_call_state&call_id=${CALL_ID}`);
        const data = await res.json();
        if (!data) { clearInterval(poll); return; }

        if (data.status === 'ended') { clearInterval(poll); endCall(false); return; }

        // Caller receives the answer
        if (IS_CALLER && data.answer && pc.signalingState === 'have-local-offer') {
            const answer = JSON.parse(data.answer);
            await pc.setRemoteDescription(new RTCSessionDescription(answer));
            document.getElementById('statusText').textContent = 'Connected';
            startTimer();
        }

        // Callee sets the offer and creates answer
        if (!IS_CALLER && data.offer && pc.signalingState === 'stable' && !pc.remoteDescription) {
            const offer = JSON.parse(data.offer);
            await pc.setRemoteDescription(new RTCSessionDescription(offer));
            const answer = await pc.createAnswer();
            await pc.setLocalDescription(answer);
            await fetch('api.php?action=answer_call', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ call_id: CALL_ID, answer: pc.localDescription })
            });
            document.getElementById('statusText').textContent = 'Connected';
            startTimer();
        }

        // Process ICE candidates
        (data.candidates || []).forEach(async row => {
            try {
                const c = JSON.parse(row.candidate);
                await pc.addIceCandidate(new RTCIceCandidate(c));
            } catch(e) {}
        });

    }, 1500);
}

function startTimer() {
    if (callTimer) return;
    callTimer = setInterval(() => {
        seconds++;
        const m = String(Math.floor(seconds / 60)).padStart(2, '0');
        const s = String(seconds % 60).padStart(2, '0');
        const el = document.getElementById('callTimer');
        if (el) el.textContent = `${m}:${s}`;
    }, 1000);
}

async function endCall(notify = true) {
    clearInterval(callTimer);
    localStream?.getTracks().forEach(t => t.stop());
    pc?.close();
    if (notify) {
        await fetch('api.php?action=end_call', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ call_id: CALL_ID })
        });
    }
    window.close();
    window.location = 'app.php';
}

// Controls
document.getElementById('endBtn')?.addEventListener('click', () => endCall(true));

document.getElementById('muteBtn')?.addEventListener('click', function() {
    muted = !muted;
    localStream?.getAudioTracks().forEach(t => t.enabled = !muted);
    this.querySelector('i').className = muted ? 'ph ph-microphone-slash' : 'ph ph-microphone';
    this.style.borderColor = muted ? 'var(--accent)' : '';
});

document.getElementById('camBtn')?.addEventListener('click', function() {
    camOff = !camOff;
    localStream?.getVideoTracks().forEach(t => t.enabled = !camOff);
    this.querySelector('i').className = camOff ? 'ph ph-video-camera-slash' : 'ph ph-video-camera';
});

document.getElementById('speakerBtn')?.addEventListener('click', function() {
    this.style.borderColor = this.style.borderColor ? '' : 'var(--primary)';
});

init();
