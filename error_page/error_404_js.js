(() => {
  "use strict";

  // 你說最多導向 rootUrl：請在此改成你的 root
  // 若你的站點實際根是 /testing_web/，保留即可；若是 /，就改成 "/"
  const ROOT_URL = "/";

  const $t = document.getElementById("t");
  const $p = document.getElementById("p");
  const $rid = document.getElementById("rid");
  const $go = document.getElementById("goRoot");

  const pad2 = (n) => String(n).padStart(2, "0");
  const fmt = (d) =>
    `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`;

  function rid() {
    // 非安全用途：只做顯示用的追蹤 ID（避免誤解成真實 trace id）
    const s = crypto?.getRandomValues ? (() => {
      const a = new Uint8Array(8);
      crypto.getRandomValues(a);
      return Array.from(a).map(x => x.toString(16).padStart(2, "0")).join("");
    })() : Math.random().toString(16).slice(2);
    return `RID-${s}`.toUpperCase();
  }

  function tick() {
    if ($t) $t.textContent = fmt(new Date());
  }

  if ($p) $p.textContent = window.location.pathname || "/";
  if ($rid) $rid.textContent = rid();
  tick();
  setInterval(tick, 1000);

  if ($go) $go.addEventListener("click", () => (window.location.href = ROOT_URL));
})();
