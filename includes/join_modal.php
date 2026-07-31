<?php
/**
 * Join room modal. Prefills/sanitizes 6-char room codes only.
 */
$join_modal_prefill_code = sanitizeRoomCode($join_modal_prefill_code ?? ($_GET['code'] ?? ''));
?>
<style>
#joinRoomModal.app-modal {
    display: none !important;
    position: fixed !important;
    inset: 0 !important;
    width: 100% !important;
    height: 100% !important;
    margin: 0 !important;
    background: rgba(45, 74, 110, 0.5) !important;
    backdrop-filter: blur(6px);
    z-index: 9999 !important;
    align-items: center !important;
    justify-content: center !important;
    box-sizing: border-box;
}
#joinRoomModal.app-modal.show {
    display: flex !important;
}
#joinRoomModal .app-modal-content {
    background: #fff;
    border-radius: 20px;
    padding: 36px;
    max-width: 480px;
    width: 92%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(74, 159, 232, 0.28);
    border: 1px solid rgba(255, 107, 157, 0.2);
    position: relative;
}
#joinRoomModal .app-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    padding-bottom: 14px;
    border-bottom: 2px solid #ffe4ef;
}
#joinRoomModal .app-modal-header h2 {
    margin: 0;
    font-size: 1.55em;
    border-bottom: none;
    padding: 0;
    background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 10px;
}
#joinRoomModal .form-actions {
    display: flex;
    gap: 12px;
    margin-top: 22px;
}
#joinRoomModal .form-actions .btn { flex: 1; }
</style>

<div id="joinRoomModal" class="app-modal" aria-hidden="true">
    <div class="app-modal-content" role="dialog" aria-modal="true">
        <div class="app-modal-header">
            <h2>
                <span>🔗</span>
                <span><?php echo htmlspecialchars(__('join_heading')); ?></span>
            </h2>
            <button type="button" class="close-modal-btn" onclick="closeJoinRoomModal()" aria-label="Close">×</button>
        </div>

        <div id="joinModalError" class="modal-error"></div>
        <div id="joinModalSuccess" class="modal-success"></div>

        <form id="joinRoomForm" class="app-modal-form" onsubmit="handleJoinRoom(event)">
            <div class="form-group">
                <label for="joinRoomCode">
                    <span>🔑</span>
                    <span><?php echo htmlspecialchars(__('room_code')); ?></span>
                </label>
                <input type="text" id="joinRoomCode" name="room_code" required
                       value="<?php echo htmlspecialchars($join_modal_prefill_code); ?>"
                       class="join-code-input"
                       placeholder="XXXXXX"
                       maxlength="6"
                       pattern="[A-Za-z0-9]{4,6}"
                       style="text-transform: uppercase;"
                       autocomplete="off"
                       inputmode="text">
            </div>

            <div class="form-group">
                <label for="joinNickname">
                    <span>👤</span>
                    <span><?php echo htmlspecialchars(__('your_nickname')); ?></span>
                </label>
                <input type="text" id="joinNickname" name="username" required
                       placeholder="<?php echo htmlspecialchars(__('nickname_placeholder')); ?>"
                       autocomplete="nickname">
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeJoinRoomModal()">
                    <?php echo htmlspecialchars(__('cancel')); ?>
                </button>
                <button type="submit" class="btn btn-primary" id="joinSubmitBtn">
                    <span>✨</span> <?php echo htmlspecialchars(__('join_room')); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    if (window.__joinModalReady) return;
    window.__joinModalReady = true;

    function sanitizeRoomCode(code) {
        return String(code || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
    }

    const JOIN_I18N = {
        joining: <?php echo json_encode(__('joining')); ?>,
        joinRoom: <?php echo json_encode(__('join_room')); ?>,
        errorFill: <?php echo json_encode(__('error_fill_room_and_name')); ?>,
        errorNetwork: <?php echo json_encode(__('error_network')); ?>,
        errorJoinFailed: <?php echo json_encode(__('error_join_failed')); ?>
    };

    const codeInput = document.getElementById('joinRoomCode');
    if (codeInput) {
        codeInput.value = sanitizeRoomCode(codeInput.value);
        codeInput.addEventListener('input', function () {
            const cleaned = sanitizeRoomCode(this.value);
            if (this.value !== cleaned) this.value = cleaned;
        });
        codeInput.addEventListener('paste', function (e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            this.value = sanitizeRoomCode(text);
        });
    }

    window.showJoinRoomModal = function (prefillCode) {
        const modal = document.getElementById('joinRoomModal');
        if (!modal) return;
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        document.getElementById('joinRoomCode').value = sanitizeRoomCode(
            prefillCode || document.getElementById('joinRoomCode').value
        );
        setTimeout(function () {
            const input = document.getElementById('joinRoomCode');
            if (input && input.value) {
                document.getElementById('joinNickname').focus();
            } else if (input) {
                input.focus();
            }
        }, 80);
    };

    window.closeJoinRoomModal = function () {
        const modal = document.getElementById('joinRoomModal');
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        document.getElementById('joinRoomForm').reset();
        document.getElementById('joinModalError').classList.remove('show');
        document.getElementById('joinModalSuccess').classList.remove('show');
        const btn = document.getElementById('joinSubmitBtn');
        btn.disabled = false;
        btn.innerHTML = '<span>✨</span> ' + JOIN_I18N.joinRoom;
    };

    window.handleJoinRoom = async function (event) {
        event.preventDefault();
        const submitBtn = document.getElementById('joinSubmitBtn');
        const errorDiv = document.getElementById('joinModalError');
        const successDiv = document.getElementById('joinModalSuccess');
        const roomCode = sanitizeRoomCode(document.getElementById('joinRoomCode').value);
        const username = document.getElementById('joinNickname').value.trim();
        document.getElementById('joinRoomCode').value = roomCode;

        errorDiv.classList.remove('show');
        successDiv.classList.remove('show');

        if (!roomCode || !username) {
            errorDiv.textContent = JOIN_I18N.errorFill;
            errorDiv.classList.add('show');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳</span> ' + JOIN_I18N.joining;

        try {
            const formData = new FormData();
            formData.append('room_code', roomCode);
            formData.append('username', username);

            const response = await fetch('api/join_room_api.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                successDiv.textContent = '✓ ' + (data.message || '');
                successDiv.classList.add('show');
                setTimeout(function () {
                    window.location.href = 'quiz.php';
                }, 600);
            } else {
                errorDiv.textContent = '✗ ' + (data.error || JOIN_I18N.errorJoinFailed);
                errorDiv.classList.add('show');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>✨</span> ' + JOIN_I18N.joinRoom;
            }
        } catch (e) {
            errorDiv.textContent = '✗ ' + JOIN_I18N.errorNetwork;
            errorDiv.classList.add('show');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>✨</span> ' + JOIN_I18N.joinRoom;
        }
    };

    document.getElementById('joinRoomModal').addEventListener('click', function (e) {
        if (e.target === this) closeJoinRoomModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('joinRoomModal');
            if (modal && modal.classList.contains('show')) closeJoinRoomModal();
        }
    });

    const params = new URLSearchParams(window.location.search);
    if (params.get('join') === '1' || document.body.dataset.autoJoin === '1') {
        showJoinRoomModal(sanitizeRoomCode(params.get('code') || ''));
    }
})();
</script>
