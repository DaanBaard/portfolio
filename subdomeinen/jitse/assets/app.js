(function () {
  "use strict";

  /* ---------- Textuurtjes (16x16, met de hand getekend door code) ---------- */
  var T = 16;
  var BLOKKEN = [
    { id: "gras", naam: "Gras", hard: 2 },
    { id: "aarde", naam: "Aarde", hard: 2 },
    { id: "steen", naam: "Steen", hard: 4 },
    { id: "kristal", naam: "Kristal", hard: 6 },
    { id: "hout", naam: "Hout", hard: 3 },
    { id: "blad", naam: "Blad", hard: 1 },
    { id: "zand", naam: "Zand", hard: 2 },
    { id: "baksteen", naam: "Baksteen", hard: 4 },
    { id: "glas", naam: "Glas", hard: 1 }
  ];
  var PER_ID = {};
  BLOKKEN.forEach(function (b) { PER_ID[b.id] = b; });

  function rng(seed) {
    var s = seed >>> 0;
    return function () {
      s = (s + 0x6D2B79F5) >>> 0;
      var t = s;
      t = Math.imul(t ^ (t >>> 15), t | 1);
      t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function kies(r, lijst) { return lijst[Math.floor(r() * lijst.length)]; }

  function teken(id) {
    var c = document.createElement("canvas");
    c.width = c.height = T;
    var g = c.getContext("2d");
    var r = rng(id.length * 9301 + id.charCodeAt(0) * 49297);
    var x, y;
    function vul(kleuren) {
      for (y = 0; y < T; y++) for (x = 0; x < T; x++) {
        g.fillStyle = kies(r, kleuren); g.fillRect(x, y, 1, 1);
      }
    }
    switch (id) {
      case "aarde":
        vul(["#8a5a33", "#8a5a33", "#7a4e2b", "#9b6a3f", "#6b4426"]);
        break;
      case "gras":
        vul(["#8a5a33", "#8a5a33", "#7a4e2b", "#9b6a3f", "#6b4426"]);
        for (x = 0; x < T; x++) {
          var diep = 3 + Math.floor(r() * 3);
          for (y = 0; y < diep; y++) {
            g.fillStyle = kies(r, ["#5bb33a", "#5bb33a", "#4ea131", "#6cc548", "#7fd456"]);
            g.fillRect(x, y, 1, 1);
          }
        }
        break;
      case "steen":
        vul(["#8b8b8b", "#8b8b8b", "#7d7d7d", "#999", "#6f6f6f"]);
        break;
      case "kristal":
        vul(["#8b8b8b", "#8b8b8b", "#7d7d7d", "#999", "#6f6f6f"]);
        [[3, 3], [10, 2], [5, 9], [11, 10], [2, 12]].forEach(function (p) {
          g.fillStyle = "#3fd6e0"; g.fillRect(p[0], p[1], 2, 2);
          g.fillStyle = "#b8fbff"; g.fillRect(p[0], p[1], 1, 1);
          g.fillStyle = "#1a8f99"; g.fillRect(p[0] + 1, p[1] + 1, 1, 1);
        });
        break;
      case "hout":
        for (y = 0; y < T; y++) {
          var plank = Math.floor(y / 4);
          for (x = 0; x < T; x++) {
            var basis = ["#b0824d", "#a67745", "#b88b55", "#a0703f"][plank];
            g.fillStyle = r() < 0.15 ? "#946437" : basis;
            g.fillRect(x, y, 1, 1);
          }
          if (y % 4 === 3) { g.fillStyle = "#6e4a26"; g.fillRect(0, y, T, 1); }
        }
        for (y = 0; y < 4; y++) {
          g.fillStyle = "#6e4a26";
          g.fillRect(y % 2 ? 11 : 4, y * 4, 1, 3);
        }
        break;
      case "blad":
        vul(["#2f8a2a", "#3a9b33", "#24701f", "#4cae3f", "#1c5c18"]);
        break;
      case "zand":
        vul(["#e3d28f", "#e3d28f", "#d6c37d", "#eddd9f", "#cdb86f"]);
        break;
      case "baksteen":
        g.fillStyle = "#c9c2b5"; g.fillRect(0, 0, T, T);
        for (y = 0; y < 4; y++) {
          var verschuif = y % 2 ? 4 : 0;
          for (x = -1; x < 2; x++) {
            var bx = x * 8 + verschuif;
            g.fillStyle = kies(r, ["#a3402c", "#963a28", "#ad4a33"]);
            g.fillRect(bx + 1, y * 4 + 1, 7, 3);
            g.fillStyle = "rgba(255,255,255,.18)";
            g.fillRect(bx + 1, y * 4 + 1, 7, 1);
          }
        }
        break;
      case "glas":
        g.fillStyle = "rgba(200,235,255,.22)"; g.fillRect(0, 0, T, T);
        g.fillStyle = "#dff4ff";
        g.fillRect(0, 0, T, 1); g.fillRect(0, 0, 1, T);
        g.fillStyle = "#9cc8de";
        g.fillRect(0, T - 1, T, 1); g.fillRect(T - 1, 0, 1, T);
        g.fillStyle = "rgba(255,255,255,.75)";
        g.fillRect(3, 3, 1, 3); g.fillRect(4, 3, 2, 1); g.fillRect(10, 9, 1, 2);
        break;
    }
    return c;
  }

  var TEX = {}, URL_VAN = {};
  BLOKKEN.forEach(function (b) {
    TEX[b.id] = teken(b.id);
    URL_VAN[b.id] = TEX[b.id].toDataURL();
  });

  document.querySelectorAll("[data-block]").forEach(function (el) {
    el.style.backgroundImage = "url(" + URL_VAN[el.getAttribute("data-block")] + ")";
  });

  /* ---------- Titel van blokjes ---------- */
  var LETTERS = {
    J: ["..###", "...#.", "...#.", "...#.", "#..#.", "#..#.", ".##.."],
    I: ["#####", "..#..", "..#..", "..#..", "..#..", "..#..", "#####"],
    T: ["#####", "..#..", "..#..", "..#..", "..#..", "..#..", "..#.."],
    S: [".####", "#....", "#....", ".###.", "....#", "....#", "####."],
    E: ["#####", "#....", "#....", "####.", "#....", "#....", "#####"]
  };
  function bouwTitel(woord) {
    var el = document.getElementById("pixelTitle");
    if (!el) return;
    var kol = woord.length * 6 - 1;
    var raster = [];
    for (var y = 0; y < 7; y++) {
      var rij = "";
      for (var i = 0; i < woord.length; i++) {
        rij += LETTERS[woord[i]][y] + (i < woord.length - 1 ? "." : "");
      }
      raster.push(rij);
    }
    el.style.gridTemplateColumns = "repeat(" + kol + ", var(--px))";
    var frag = document.createDocumentFragment();
    for (y = 0; y < 7; y++) for (var x = 0; x < kol; x++) {
      var s = document.createElement("span");
      if (raster[y][x] === "#") {
        var boven = y > 0 && raster[y - 1][x] === "#";
        s.style.backgroundImage = "url(" + URL_VAN[boven ? "aarde" : "gras"] + ")";
        s.style.backgroundSize = "cover";
      }
      frag.appendChild(s);
    }
    el.appendChild(frag);
    function maat() {
      var px = Math.max(8, Math.min(22, Math.floor((window.innerWidth - 40) / kol)));
      el.style.setProperty("--px", px + "px");
    }
    maat();
    window.addEventListener("resize", maat);
  }
  bouwTitel("JITSE");

  /* ---------- Opslag ---------- */
  var SLEUTEL = "jitse-wereld-v1";
  var BEGIN_VOORRAAD = { gras: 0, aarde: 0, steen: 0, kristal: 0, hout: 16, blad: 16, zand: 16, baksteen: 16, glas: 8 };
  var staat;
  try { staat = JSON.parse(localStorage.getItem(SLEUTEL)); } catch (e) { staat = null; }
  if (!staat || typeof staat !== "object") staat = {};
  if (!staat.voorraad) staat.voorraad = Object.assign({}, BEGIN_VOORRAAD);
  BLOKKEN.forEach(function (b) {
    if (typeof staat.voorraad[b.id] !== "number") staat.voorraad[b.id] = BEGIN_VOORRAAD[b.id];
  });
  if (typeof staat.gekozen !== "number") staat.gekozen = 4;

  function bewaar() {
    try { localStorage.setItem(SLEUTEL, JSON.stringify(staat)); } catch (e) { /* privé-venster: niet erg */ }
  }

  function zeg(id, tekst) {
    var el = document.getElementById(id);
    if (!el) return;
    el.textContent = tekst;
    clearTimeout(el._t);
    el._t = setTimeout(function () { el.textContent = ""; }, 2500);
  }

  /* ---------- Balk ---------- */
  var balk = document.getElementById("hotbar");
  var slots = [];
  BLOKKEN.forEach(function (b, i) {
    var knop = document.createElement("button");
    knop.type = "button";
    knop.className = "slot";
    knop.innerHTML = '<i style="background-image:url(' + URL_VAN[b.id] + ')"></i><b></b>';
    knop.addEventListener("click", function () { kiesSlot(i); });
    balk.appendChild(knop);
    slots.push(knop);
  });
  function tekenBalk() {
    BLOKKEN.forEach(function (b, i) {
      var n = staat.voorraad[b.id];
      var knop = slots[i];
      knop.querySelector("b").textContent = n > 0 ? n : "";
      knop.classList.toggle("leeg", n <= 0);
      knop.setAttribute("aria-pressed", i === staat.gekozen ? "true" : "false");
      knop.setAttribute("aria-label", b.naam + ": " + n + (i === staat.gekozen ? ", gekozen" : ""));
      knop.title = b.naam + " (" + n + ")";
    });
  }
  function kiesSlot(i) {
    staat.gekozen = i;
    tekenBalk();
    bewaar();
  }
  document.addEventListener("keydown", function (e) {
    if (e.target && /input|textarea/i.test(e.target.tagName)) return;
    var n = parseInt(e.key, 10);
    if (n >= 1 && n <= 9) kiesSlot(n - 1);
  });
  tekenBalk();

  /* ---------- Hulpje: klik naar vakje ---------- */
  function vakje(canvas, e, kolommen, rijen) {
    var rect = canvas.getBoundingClientRect();
    var x = Math.floor((e.clientX - rect.left) / rect.width * kolommen);
    var y = Math.floor((e.clientY - rect.top) / rect.height * rijen);
    if (x < 0 || y < 0 || x >= kolommen || y >= rijen) return null;
    return { x: x, y: y };
  }

  /* ---------- Hakken ---------- */
  var mijn = document.getElementById("mijn");
  var mg = mijn.getContext("2d");
  var MK = window.innerWidth < 620 ? 10 : 20, MR = 6;
  var grond, schade;

  function nieuweGrond() {
    var r = rng(Date.now() & 0xffffffff);
    grond = [];
    schade = [];
    for (var y = 0; y < MR; y++) {
      var rij = [], sr = [];
      for (var x = 0; x < MK; x++) {
        var id = y === 0 ? "gras" : y < 3 ? "aarde" : (r() < (y === MR - 1 ? 0.16 : 0.08) ? "kristal" : "steen");
        rij.push(id); sr.push(0);
      }
      grond.push(rij); schade.push(sr);
    }
    staat.grond = grond;
    bewaar();
    tekenMijn();
  }

  function scheuren(g, px, py, s, fase) {
    // fase 0..1: steeds meer barsten
    g.fillStyle = "rgba(0,0,0,.65)";
    var lijnen = [
      [8, 8, 1, 0], [8, 8, -1, 1], [8, 8, 0, -1], [8, 8, 1, 1], [8, 8, -1, -1], [8, 8, 1, -1]
    ];
    var aantal = Math.ceil(fase * lijnen.length);
    var lengte = 3 + Math.round(fase * 5);
    for (var i = 0; i < aantal; i++) {
      var l = lijnen[i];
      for (var k = 0; k < lengte; k++) {
        var x = l[0] + l[2] * k + (k % 3 === 2 ? l[3] : 0);
        var y = l[1] + l[3] * k + (k % 3 === 2 ? l[2] : 0);
        if (x >= 0 && x < T && y >= 0 && y < T) g.fillRect(px + x * s, py + y * s, s, s);
      }
    }
  }

  function tekenMijn() {
    mijn.width = MK * T;
    mijn.height = MR * T;
    mg.imageSmoothingEnabled = false;
    for (var y = 0; y < MR; y++) for (var x = 0; x < MK; x++) {
      var id = grond[y][x];
      if (id) {
        mg.drawImage(TEX[id], x * T, y * T);
        if (schade[y][x] > 0) scheuren(mg, x * T, y * T, 1, schade[y][x] / PER_ID[id].hard);
      } else {
        if (y === 0) {
          mg.fillStyle = document.body.classList.contains("nacht") ? "#26305e" : "#87c9ff";
          mg.fillRect(x * T, y * T, T, T);
        } else {
          mg.fillStyle = "#2b211a";
          mg.fillRect(x * T, y * T, T, T);
          mg.fillStyle = "#231a14";
          mg.fillRect(x * T, y * T, T, 2);
        }
      }
    }
  }

  mijn.addEventListener("click", function (e) {
    var v = vakje(mijn, e, MK, MR);
    if (!v) return;
    var id = grond[v.y][v.x];
    if (!id) return;
    schade[v.y][v.x]++;
    if (schade[v.y][v.x] >= PER_ID[id].hard) {
      grond[v.y][v.x] = null;
      schade[v.y][v.x] = 0;
      staat.voorraad[id]++;
      staat.grond = grond;
      bewaar();
      tekenBalk();
      zeg("hakMelding", "+1 " + PER_ID[id].naam + "!");
    }
    tekenMijn();
  });

  document.getElementById("nieuweGrond").addEventListener("click", function () {
    nieuweGrond();
    zeg("hakMelding", "Verse grond!");
  });

  if (Array.isArray(staat.grond) && staat.grond.length === MR && staat.grond[0].length === MK) {
    grond = staat.grond;
    schade = grond.map(function (rij) { return rij.map(function () { return 0; }); });
    tekenMijn();
  } else {
    nieuweGrond();
  }

  /* ---------- Bouwen ---------- */
  var bouw = document.getElementById("bouw");
  var bg = bouw.getContext("2d");
  var BK = 16, BR = 10;
  if (!Array.isArray(staat.bouw) || staat.bouw.length !== BR) {
    staat.bouw = [];
    for (var by = 0; by < BR; by++) {
      var brij = [];
      for (var bx = 0; bx < BK; bx++) brij.push(null);
      staat.bouw.push(brij);
    }
  }

  function tekenBouw() {
    var S = 2; // iets scherper rooster
    bouw.width = BK * T * S;
    bouw.height = BR * T * S;
    bg.imageSmoothingEnabled = false;
    bg.clearRect(0, 0, bouw.width, bouw.height);
    bg.fillStyle = "rgba(255,255,255,.18)";
    for (var x = 1; x < BK; x++) bg.fillRect(x * T * S, 0, 1, bouw.height);
    for (var y = 1; y < BR; y++) bg.fillRect(0, y * T * S, bouw.width, 1);
    for (y = 0; y < BR; y++) for (x = 0; x < BK; x++) {
      var id = staat.bouw[y][x];
      if (id && TEX[id]) bg.drawImage(TEX[id], x * T * S, y * T * S, T * S, T * S);
    }
  }

  bouw.addEventListener("click", function (e) {
    var v = vakje(bouw, e, BK, BR);
    if (!v) return;
    var hier = staat.bouw[v.y][v.x];
    if (hier) {
      staat.bouw[v.y][v.x] = null;
      staat.voorraad[hier]++;
      zeg("bouwMelding", PER_ID[hier].naam + " terug in je balk.");
    } else {
      var b = BLOKKEN[staat.gekozen];
      if (staat.voorraad[b.id] <= 0) {
        zeg("bouwMelding", "Geen " + b.naam.toLowerCase() + " meer. Hak eerst wat uit de grond!");
        return;
      }
      staat.voorraad[b.id]--;
      staat.bouw[v.y][v.x] = b.id;
    }
    bewaar();
    tekenBalk();
    tekenBouw();
  });

  document.getElementById("leegmaken").addEventListener("click", function () {
    var n = 0;
    for (var y = 0; y < BR; y++) for (var x = 0; x < BK; x++) {
      var id = staat.bouw[y][x];
      if (id) { staat.voorraad[id]++; staat.bouw[y][x] = null; n++; }
    }
    bewaar();
    tekenBalk();
    tekenBouw();
    zeg("bouwMelding", n ? n + " blokken terug in je balk." : "Het bouwveld was al leeg.");
  });

  tekenBouw();

  /* ---------- Dag en nacht ---------- */
  var knopDN = document.getElementById("dagnacht");
  function zetNacht(aan) {
    document.body.classList.toggle("nacht", aan);
    knopDN.textContent = aan ? "Dag" : "Nacht";
    knopDN.setAttribute("aria-pressed", aan ? "true" : "false");
    staat.nacht = aan;
    bewaar();
    tekenMijn();
  }
  knopDN.addEventListener("click", function () { zetNacht(!document.body.classList.contains("nacht")); });
  zetNacht(!!staat.nacht);

  document.getElementById("jaar").textContent = new Date().getFullYear();
})();
