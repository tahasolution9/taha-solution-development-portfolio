// Taha Solutions — Two-Door Studio mode switch + services
(function () {
  var services = [
    ["🐘", "PHP Development", "Fast, affordable custom websites and booking systems that just work.", "PHP 8, MySQL, PDO, MVC structure, REST endpoints, secure sessions."],
    ["🧱", "Laravel", "Dashboards and business systems your team will actually enjoy using.", "Eloquent, Blade, queues, policies, form requests, API resources."],
    ["🐍", "Django", "Secure platforms for courses, members and content-heavy ideas.", "Django ORM, class-based views, auth, admin, forms & validation."],
    ["⚡", "Full Stack", "One builder for the whole product — screens, server and database.", "Node/Express, PostgreSQL, JWT auth, REST APIs, responsive front end."],
    ["📝", "WordPress", "A website you can update yourself, without calling a developer.", "Custom themes, WooCommerce, speed & security hardening."],
    ["🛍️", "Shopify", "A store that looks premium and makes checkout effortless.", "Theme customisation, product setup, conversion-focused layout."],
    ["🎨", "Webflow", "Pixel-perfect marketing sites with smooth animations, fast.", "CMS collections, interactions, responsive design system."],
    ["🧭", "UI/UX Design", "Screens designed around your customer, not around a template.", "Wireframes, design systems, accessible components, prototypes."],
    ["🔍", "QA / Software Testing", "3 years of testing experience: I find bugs before your users do.", "Functional & regression testing, cross-device, detailed bug reports."]
  ];
  var grid = document.getElementById("service-grid");
  services.forEach(function (s) {
    var el = document.createElement("article");
    el.className = "service";
    el.innerHTML = '<div class="icon" aria-hidden="true">' + s[0] + "</div><h3>" + s[1] +
      '</h3><p class="only-lounge">' + s[2] + '</p><p class="only-workshop">' + s[3] + "</p>";
    grid.appendChild(el);
  });

  var btnL = document.getElementById("btn-lounge");
  var btnW = document.getElementById("btn-workshop");
  function setMode(mode) {
    document.body.dataset.mode = mode;
    btnL.classList.toggle("active", mode === "lounge");
    btnW.classList.toggle("active", mode === "workshop");
    btnL.setAttribute("aria-pressed", mode === "lounge");
    btnW.setAttribute("aria-pressed", mode === "workshop");
    try { localStorage.setItem("ts-mode", mode); } catch (e) {}
  }
  btnL.addEventListener("click", function () { setMode("lounge"); });
  btnW.addEventListener("click", function () { setMode("workshop"); });
  var params = new URLSearchParams(location.search);
  var initial = params.get("mode") || (function () { try { return localStorage.getItem("ts-mode"); } catch (e) { return null; } })();
  if (initial === "workshop" || initial === "lounge") setMode(initial);
})();
