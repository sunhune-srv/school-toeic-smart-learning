(() => {
  "use strict";

  const BUILD_TAG = "v1"; // 純顯示用，你可手動改版號

  const $ = (id) => document.getElementById(id);

  const pad2 = (n) => String(n).padStart(2, "0");
  const fmt = (d) =>
    `${d.getFullYear()}-${pad2(d.getMonth()+1)}-${pad2(d.getDate())} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())}`;

  function tick(){
    const t = $("time");
    if (t) t.textContent = fmt(new Date());
  }

  function setResult(pill, statusEl, ok, status){
    statusEl.textContent = String(status);
    pill.textContent = ok ? "OK" : "FAIL";
    pill.classList.remove("ok","bad");
    pill.classList.add(ok ? "ok" : "bad");
  }

  async function headOrGet(url){
    // 先 HEAD；若環境不允許 HEAD 再 fallback GET
    try{
      return await fetch(url, { method:"HEAD", cache:"no-store" });
    }catch{
      return await fetch(url, { method:"GET", cache:"no-store" });
    }
  }

  async function check(url, pillId, statusId){
    const pill = $(pillId);
    const st = $(statusId);
    if (!pill || !st) return;

    try{
      const r = await headOrGet(url);
      const ok = r.status >= 200 && r.status < 400;
      setResult(pill, st, ok, r.status);
    }catch{
      setResult(pill, st, false, "ERR");
    }
  }

  function init(){
    const path = $("path");
    const host = $("host");
    const ua = $("ua");
    const build = $("build");

    if (path) path.textContent = location.pathname || "/";
    if (host) host.textContent = location.host || "-";
    if (ua) ua.textContent = navigator.userAgent || "-";
    if (build) build.textContent = BUILD_TAG;

    tick();
    setInterval(tick, 1000);

    const reload = $("reload");
    if (reload) reload.addEventListener("click", () => location.reload());

    // Self-checks：確認 error pages 靜態可取用（能抓到就代表 rewrite 排除/檔案存在）
    check("/error_page/error_404.html", "c404", "s404");
    check("/error_page/error_403.html", "c403", "s403");
    check("/error_page/error_500.html", "c500", "s500");
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
