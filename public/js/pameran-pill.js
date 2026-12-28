(function () {
  var styleId = 'hostinger-flash-sweep-style';
  if (!document.getElementById(styleId)) {
    var st = document.createElement('style');
    st.id = styleId;
    st.textContent =
      '@keyframes hostinger-flash-sweep{0%{transform:translateX(-180%) rotate(22deg);}12.5%{transform:translateX(460%) rotate(22deg);}100%{transform:translateX(460%) rotate(22deg);}}' +
      '@media(max-width:480px){#pameran-hostinger-pill{bottom:14px !important;gap:8px !important;padding:6px 8px 6px 14px !important;font-size:11.5px !important;}#pameran-hostinger-pill .php-hide-xs{display:none !important;}}';
    document.head.appendChild(st);
  }

  var pill = document.getElementById('pameran-hostinger-pill');
  var timerEl = document.getElementById('pameran-pill-countdown');
  if (!pill || !timerEl) return;

  var targetMs = new Date('2026-12-11T23:59:59+07:00').getTime();
  function pad(n) { return n < 10 ? '0' + n : String(n); }

  function renderCountdown() {
    var diff = Math.max(0, targetMs - Date.now());
    var totalSec = Math.floor(diff / 1000);
    var days = Math.floor(totalSec / 86400);
    var hours = Math.floor((totalSec % 86400) / 3600);
    var mins = Math.floor((totalSec % 3600) / 60);
    var secs = totalSec % 60;

    if (days >= 1) {
      timerEl.innerHTML =
        pad(days) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">hr</small> : ' +
        pad(hours) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">j</small> : ' +
        pad(mins) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">mnt</small>';
    } else {
      timerEl.innerHTML =
        pad(hours) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">j</small> : ' +
        pad(mins) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">mnt</small> : ' +
        pad(secs) + ' <small style="font-size:12px;font-weight:500;color:rgba(255,255,255,0.68);">dtk</small>';
    }
  }

  renderCountdown();
  setInterval(renderCountdown, 1000);
})();