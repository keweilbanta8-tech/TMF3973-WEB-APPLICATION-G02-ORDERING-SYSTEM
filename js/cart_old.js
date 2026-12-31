// Front-end demo: data is kept in the browser until the PHP back end replaces it.
const products = {
  1: { name: "Kopi Cloud", cat: "Basic Brew", np: 12.0, mp: 10.0, img: "https://images.unsplash.com/photo-1517701604599-bb29b565090c?auto=format&fit=crop&w=800&q=85" },
  2: { name: "Gula Apong Latte", cat: "Artisan Brew", np: 14.0, mp: 11.5, img: "https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?auto=format&fit=crop&w=800&q=85" },
  3: { name: "Cocoa Oat Bliss", cat: "Non-Coffee", np: 13.0, mp: 11.0, img: "https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?auto=format&fit=crop&w=800&q=85" },
  4: { name: "Long Black", cat: "Basic Brew", np: 9.0, mp: 7.5, img: "https://images.unsplash.com/photo-1521302080334-4bebac2763a6?auto=format&fit=crop&w=800&q=85" },
  5: { name: "Pandan Matcha", cat: "Non-Coffee", np: 15.0, mp: 12.5, img: "https://images.unsplash.com/photo-1536256263959-770b48d82b0a?auto=format&fit=crop&w=800&q=85" },
  6: { name: "Orange Cold Brew", cat: "Artisan Brew", np: 14.0, mp: 12.0, img: "https://images.unsplash.com/photo-1517959105821-eaf2591984ca?auto=format&fit=crop&w=800&q=85" },
  7: { name: "Hot Caramel Latte", cat: "Hot Beverages", np: 13.0, mp: 11.0, img: "https://images.unsplash.com/photo-1561882468-9110e03e0f78?auto=format&fit=crop&w=800&q=85" }
};
const $ = id => document.getElementById(id);
const rm = n => "RM " + n.toFixed(2);
const page = document.body.dataset.page;
const icon = d => `<svg viewBox="0 0 24 24"><path d="${d}"/></svg>`;
let cart = JSON.parse(localStorage.getItem("rrCart")) || {};

const sum = key => Object.entries(cart).reduce((t, [id, q]) => t + products[id][key] * q, 0);

function render() {
  const list = Object.entries(cart);
  const count = list.reduce((t, [, q]) => t + q, 0);
  $("badge").textContent = count;
  $("badge").hidden = !count;
  if (page === "receipt") return;
  $("empty").hidden = count > 0;
  $("content").hidden = !count;
  const key = page === "cart" ? "np" : "mp";
  $("lines").innerHTML = list.map(([id, q]) =>
    `<div class="line"><span>${products[id].name} × ${q}</span><b>${rm(products[id][key] * q)}</b></div>`).join("");
  $("total").textContent = rm(sum(key));
  if (page !== "cart") return;
  $("count").textContent = `(${count} items)`;
  $("save").textContent = `Save ${rm(sum("np") - sum("mp"))}!`;
  $("items").innerHTML = list.map(([id, q]) => {
    const p = products[id];
    return `<div class="item"><img src="${p.img}" alt=""><div>
      <p class="cat">${p.cat}</p><h2>${p.name}</h2><p class="np">NP: ${rm(p.np)}</p>
      <div class="controls"><div class="qty">
        <button data-id="${id}" data-add="-1" aria-label="Decrease ${p.name}">${icon("M5 12h14")}</button>
        <span>${q}</span>
        <button data-id="${id}" data-add="1" aria-label="Increase ${p.name}">${icon("M12 5v14M5 12h14")}</button>
      </div>
      <button class="remove" data-id="${id}" data-add="${-q}" aria-label="Remove ${p.name}">${icon("M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5")}</button>
      </div></div></div>`;
  }).join("");
}

$("toggle").onclick = () => $("nav").classList.toggle("open");

if (page === "cart") $("items").onclick = e => {
  const b = e.target.closest("button");
  if (!b) return;
  const id = b.dataset.id;
  cart[id] += Number(b.dataset.add);
  if (cart[id] <= 0) delete cart[id];
  localStorage.setItem("rrCart", JSON.stringify(cart));
  render();
};

// if (page === "checkout") $("content").onsubmit = e => {
//   e.target.elements.cart.value = JSON.stringify(cart);
// };

if (page === "checkout") $("content").onsubmit = e => {
  e.preventDefault();
  const order = Object.fromEntries(new FormData(e.target));
  order.no = "ORD-" + Date.now().toString().slice(-6);
  order.date = new Date().toLocaleString("en-MY");
  order.items = Object.entries(cart).map(([id, q]) => ({ name: products[id].name, price: products[id].mp, qty: q }));
  order.total = sum("mp");
  localStorage.setItem("rrOrder", JSON.stringify(order));
  localStorage.setItem("rrCart", "{}");
  location.href = "receipt.html";
};

render();
