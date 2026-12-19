@once
<div id="volt-rbac-tooltip-root" style="position:fixed;inset:0;pointer-events:none;z-index:99999;">
    <div id="volt-rbac-tooltip-card" style="display:none;position:fixed;max-width:340px;padding:12px 14px;border-radius:12px;background:#151517;color:#F5F5F6;border:1px solid rgba(224,27,27,0.38);box-shadow:0 16px 40px rgba(0,0,0,0.48),0 0 24px rgba(224,27,27,0.14);font-size:12px;line-height:1.5;pointer-events:none;transition:opacity 0.14s ease;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
            <strong id="volt-tip-title" style="font-size:12.5px;font-weight:800;color:#FFFFFF;"></strong>
            <span id="volt-tip-badge" style="display:none;font-size:10px;font-weight:700;padding:2px 7px;border-radius:999px;background:rgba(0,166,224,0.18);color:#38BDF8;border:1px solid rgba(56,189,248,0.35);white-space:nowrap;"></span>
        </div>
        <div id="volt-tip-desc" style="color:#D4D4D8;font-size:11.5px;line-height:1.5;"></div>
        <div id="volt-tip-risk" style="display:none;margin-top:8px;padding:5px 8px;border-radius:8px;font-size:11px;font-weight:700;"></div>
    </div>
</div>
<script>
    window.voltShowRbacTip = function (el) {
        const card = document.getElementById('volt-rbac-tooltip-card');
        if (!card || !el) return;

        const titleEl = document.getElementById('volt-tip-title');
        const descEl = document.getElementById('volt-tip-desc');
        const badgeEl = document.getElementById('volt-tip-badge');
        const riskEl = document.getElementById('volt-tip-risk');

        titleEl.textContent = el.dataset.tipTitle || '';
        descEl.textContent = el.dataset.tipDesc || '';

        if (el.dataset.tipBadge) {
            badgeEl.textContent = el.dataset.tipBadge;
            badgeEl.style.display = 'inline-flex';
        } else {
            badgeEl.style.display = 'none';
        }

        const risk = el.dataset.tipRisk || '';
        const note = el.dataset.tipRiskNote || '';
        if (note) {
            riskEl.textContent = note;
            riskEl.style.display = 'block';
            if (risk === 'critical') {
                riskEl.style.background = 'rgba(224,27,27,0.18)';
                riskEl.style.color = '#FCA5A5';
                riskEl.style.border = '1px solid rgba(224,27,27,0.38)';
            } else {
                riskEl.style.background = 'rgba(245,158,11,0.16)';
                riskEl.style.color = '#FCD34D';
                riskEl.style.border = '1px solid rgba(245,158,11,0.35)';
            }
        } else {
            riskEl.style.display = 'none';
        }

        card.style.display = 'block';
        const rect = el.getBoundingClientRect();
        const cardRect = card.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        let left = rect.left + (rect.width / 2) - (cardRect.width / 2);
        left = Math.max(12, Math.min(left, vw - cardRect.width - 12));

        let top = rect.bottom + 10;
        if (top + cardRect.height > vh - 12) {
            top = Math.max(12, rect.top - cardRect.height - 10);
        }

        card.style.left = left + 'px';
        card.style.top = top + 'px';
    };

    window.voltHideRbacTip = function () {
        const card = document.getElementById('volt-rbac-tooltip-card');
        if (card) card.style.display = 'none';
    };
</script>
@endonce
