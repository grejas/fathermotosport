#!/usr/bin/env python3
"""
Datos en vivo de fathermotosport.com para la IA de WhatsApp (Meta Business AI).

Lee la API pública (productos, tallas con stock, plazos de envío por país, métodos de
pago y promos) y escribe:
  - <salida>/datos.json        foto de los datos, para comparar la próxima vez
  - <salida>/informacion.md    sección "Información del negocio: envíos y pagos"
  - <salida>/catalogo.md       sección "Catálogo con precios"
  - <salida>/cambios.md        qué cambió respecto de --anterior (si se pasa)

Uso:  python3 catalogo_ia.py --salida /tmp/ia [--anterior datos.json]
Solo lectura: no toca la web ni el panel.
"""
import argparse
import json
import os
import re
import sys
import urllib.request
from datetime import datetime, timedelta, timezone

API = "https://api.fathermotosport.com/api/v1"
WEB = "https://www.fathermotosport.com"
TZ_BO = timezone(timedelta(hours=-4))

# Misma lista que fathermotosport-web/lib/data/shippingCountries.ts (40 destinos).
AMERICA = {"AR": "Argentina", "BR": "Brasil", "BO": "Bolivia", "CL": "Chile", "PE": "Perú", "PY": "Paraguay",
           "UY": "Uruguay", "EC": "Ecuador", "CO": "Colombia", "VE": "Venezuela", "MX": "México",
           "US": "Estados Unidos", "CA": "Canadá", "CR": "Costa Rica", "PA": "Panamá", "GT": "Guatemala",
           "SV": "El Salvador", "HN": "Honduras", "NI": "Nicaragua", "DO": "República Dominicana"}
EUROPA = {"ES": "España", "PT": "Portugal", "FR": "Francia", "IT": "Italia", "DE": "Alemania",
          "GB": "Reino Unido", "BE": "Bélgica", "NL": "Países Bajos", "CH": "Suiza", "AT": "Austria",
          "SE": "Suecia", "NO": "Noruega", "DK": "Dinamarca", "FI": "Finlandia", "IE": "Irlanda",
          "PL": "Polonia", "CZ": "República Checa", "HU": "Hungría", "RO": "Rumania", "GR": "Grecia"}
# Fuera del checkout de la web (WEB_EXCLUDED_COUNTRIES).
EXCLUIDOS = {"BR", "BO", "PY", "EC"}
ORDEN_CATEGORIAS = ["Cascos", "Guantes", "Chaquetas", "Botas", "Sudaderas", "Accesorios", "Repuestos"]
ORDEN_TALLAS = ["XS", "S", "M", "L", "XL", "XXL", "XXXL", "3XL"]


def get(path):
    req = urllib.request.Request(API + path, headers={"Accept": "application/json", "User-Agent": "fms-ia-whatsapp"})
    with urllib.request.urlopen(req, timeout=40) as r:
        return json.load(r)


def productos():
    out, pagina = [], 1
    while True:
        d = get(f"/products?per_page=50&page={pagina}")
        out += d["data"]
        if pagina >= d["meta"]["last_page"]:
            return out
        pagina += 1


def clave_talla(t):
    t = str(t).strip().upper()
    if t in ORDEN_TALLAS:
        return (0, ORDEN_TALLAS.index(t), t)
    m = re.match(r"^(\d+(?:[.,]\d+)?)", t)
    return (1, float(m.group(1).replace(",", ".")), t) if m else (2, 0, t)


def tallas(p):
    ts = sorted({v["size"] for v in p.get("variants") or [] if v.get("is_active", True) and (v.get("stock") or 0) > 0 and v.get("size")},
                key=clave_talla)
    return ts


def recolectar():
    ajustes = get("/store/settings")["data"]
    envios = {}
    for code, nombre in {**AMERICA, **EUROPA}.items():
        if code in EXCLUIDOS:
            continue
        try:
            d = get(f"/shipping/calculate?country_code={code}&weight_kg=1.4")
            ops = [o for o in d.get("options", []) if o.get("estimated_days_max") is not None]
            mejor = min(ops, key=lambda o: o["estimated_days_max"]) if ops else None
            envios[code] = {
                "pais": nombre,
                "zona": "America" if code in AMERICA else "Europa",
                "precio": float(mejor["price"]) if mejor else None,
                "min": mejor["estimated_days_min"] if mejor else None,
                "max": mejor["estimated_days_max"] if mejor else None,
            }
        except Exception as e:  # un país que falla no frena el resto
            envios[code] = {"pais": nombre, "zona": "America" if code in AMERICA else "Europa", "error": str(e)}

    prods = []
    for p in productos():
        if not p.get("is_active", True):
            continue
        prods.append({
            "slug": p["slug"],
            "nombre": p["name"].strip(),
            "categoria": (p.get("category") or {}).get("name") or "Otros",
            "precio": float(p["price"]),
            "final": float(p.get("final_price") or p["price"]),
            "tallas": tallas(p),
            "stock": bool(p.get("in_stock")),
        })
    return {
        "fecha": datetime.now(TZ_BO).strftime("%Y-%m-%d"),
        "pagos": ajustes.get("payment_methods", {}),
        "promos": ajustes.get("promos", {}),
        "whatsapp": ajustes.get("whatsapp"),
        "envios": envios,
        "productos": sorted(prods, key=lambda x: (ORDEN_CATEGORIAS.index(x["categoria"]) if x["categoria"] in ORDEN_CATEGORIAS else 99, x["final"], x["nombre"])),
    }


def usd(n):
    return f"{n:,.2f}"


def fecha_larga(iso):
    a, m, d = iso.split("-")
    return f"{int(d)}/{int(m)}/{a}"


def md_informacion(datos):
    f = fecha_larga(datos["fecha"])
    por_plazo = {}
    for e in datos["envios"].values():
        if e.get("max") is None:
            continue
        rango = f"{e['min']}–{e['max']} días" if e["min"] != e["max"] else f"{e['max']} días"
        por_plazo.setdefault((e["max"], e["min"], rango), []).append(e["pais"])
    filas = "\n".join(f"| {r} | {', '.join(sorted(ps))} |" for (_, _, r), ps in sorted(por_plazo.items()))
    gratis = all((e.get("precio") or 0) == 0 for e in datos["envios"].values() if "error" not in e)
    pm = datos["pagos"]
    pagos = ["Tarjeta de crédito o débito (Visa, Mastercard, Amex) y billeteras (Apple Pay, Google Pay), en todos los países."]
    pagos.append("Afterpay: 4 cuotas sin intereses cada 2 semanas, solo para envíos a Estados Unidos (compras de hasta 4.000 USD).")
    if pm.get("mercadopago_mx"):
        pagos.append("Mercado Pago (tarjeta, OXXO o saldo), solo México: se cobra en pesos mexicanos al tipo de cambio del día.")
    if pm.get("us_bank"):
        pagos.append("Transferencia bancaria en USD (ACH o wire), solo desde un banco de Estados Unidos.")
    if pm.get("sepa"):
        pagos.append("Transferencia bancaria SEPA en euros, solo para envíos a Europa.")
    cripto = []
    if pm.get("binance_pay"):
        cripto.append("Binance Pay (USDT, USDC o BTC con QR, sin elegir red)")
    if pm.get("usdt_trc20"):
        cripto.append("USDT por TRON (TRC20)")
    if pm.get("usdt_bep20"):
        cripto.append("USDT por BNB Smart Chain (BEP20)")
    if pm.get("btc"):
        cripto.append("Bitcoin (red Bitcoin)")
    if pm.get("btc_bep20"):
        cripto.append("Bitcoin por BNB Smart Chain (BEP20)")
    if cripto:
        pagos.append("Criptomonedas, en todos los países: " + "; ".join(cripto) + ".")
    pagos.append("PayPal: " + ("pago manual, se confirma por WhatsApp." if pm.get("paypal_manual") else "por ahora no se acepta; ofrecer los otros métodos."))
    lista = "\n".join(f"- {x}" for x in pagos)
    promo = ""
    hb = (datos["promos"] or {}).get("helmet_bundle") or {}
    if hb.get("active"):
        promo = f"\n\n**Promoción vigente:** {hb.get('percent')}% de descuento en los cascos al comprar {hb.get('min_qty')} o más" + (f", hasta el {hb['until']}" if hb.get("until") else "") + "."
    return (
        f"Datos leídos de la web en vivo el {f} (se actualizan solos cada semana). Precios en dólares (USD)"
        + (", envío gratis por pedido y sin límite de peso." if gratis else ".")
        + "\n\n| Plazo estimado de entrega | Países |\n| --- | --- |\n" + filas
        + "\n\nLa web no vende a Brasil (se atiende por Mercado Livre Brasil), Bolivia, Paraguay ni Ecuador: en esos casos, transferir a una persona."
        + "\n\n**Formas de pago en la web**\n\n" + lista + "\n- Compra 100% segura y garantizada." + promo
        + "\n\n**Cómo se compra:** el cliente entra al link del producto, elige talla y país, y paga en el checkout. Con transferencia o cripto, la web le muestra el monto exacto y los datos; el equipo confirma el pago y le llega un correo."
    )


def md_catalogo(datos):
    f = fecha_larga(datos["fecha"])
    bloques = [f"Precios y tallas con stock leídos de la web el {f} ({len(datos['productos'])} productos). Se actualiza solo cada semana; cada nombre lleva al producto en la web."]
    grupos = {}
    for p in datos["productos"]:
        grupos.setdefault(p["categoria"], []).append(p)
    for cat in sorted(grupos, key=lambda c: ORDEN_CATEGORIAS.index(c) if c in ORDEN_CATEGORIAS else 99):
        filas = []
        for p in grupos[cat]:
            precio = usd(p["final"]) if p["final"] >= p["precio"] else f"{usd(p['final'])} (antes {usd(p['precio'])})"
            t = ", ".join(p["tallas"]) if p["tallas"] else ("Única" if p["stock"] else "Agotado")
            nombre = p["nombre"].replace("|", "/")
            filas.append(f"| [{nombre}]({WEB}/product/{p['slug']}) | {precio} | {t} |")
        bloques.append(f"**{cat}**\n\n| Producto | Precio (USD) | Tallas con stock |\n| --- | --- | --- |\n" + "\n".join(filas))
    return "\n\n".join(bloques)


def md_cambios(ant, act):
    cambios = []
    pa = {p["slug"]: p for p in ant.get("productos", [])}
    pn = {p["slug"]: p for p in act["productos"]}
    for s in sorted(set(pn) - set(pa), key=lambda s: pn[s]["nombre"]):
        cambios.append(f"Nuevo: {pn[s]['nombre']} ({usd(pn[s]['final'])} USD)")
    for s in sorted(set(pa) - set(pn), key=lambda s: pa[s]["nombre"]):
        cambios.append(f"Ya no está en la web: {pa[s]['nombre']}")
    for s in sorted(set(pa) & set(pn), key=lambda s: pn[s]["nombre"]):
        a, b = pa[s], pn[s]
        if abs(a["final"] - b["final"]) > 0.005:
            cambios.append(f"Precio: {b['nombre']} {usd(a['final'])} → {usd(b['final'])} USD")
        if a["tallas"] != b["tallas"]:
            sin = [t for t in a["tallas"] if t not in b["tallas"]]
            con = [t for t in b["tallas"] if t not in a["tallas"]]
            partes = []
            if sin:
                partes.append("se agotó " + ", ".join(sin))
            if con:
                partes.append("volvió " + ", ".join(con))
            if not b["tallas"]:
                partes = ["sin stock"]
            cambios.append(f"Tallas: {b['nombre']}: " + "; ".join(partes))
    for code, e in act["envios"].items():
        v = ant.get("envios", {}).get(code)
        if v and (v.get("min"), v.get("max"), v.get("precio")) != (e.get("min"), e.get("max"), e.get("precio")):
            cambios.append(f"Envío a {e['pais']}: {v.get('min')}–{v.get('max')} → {e.get('min')}–{e.get('max')} días")
    if ant.get("pagos") != act["pagos"]:
        for k in sorted(set(ant.get("pagos", {})) | set(act["pagos"])):
            if bool(ant.get("pagos", {}).get(k)) != bool(act["pagos"].get(k)):
                cambios.append(f"Pago {k}: {'activado' if act['pagos'].get(k) else 'desactivado'}")
    if ant.get("promos") != act["promos"]:
        cambios.append("Cambió la promoción vigente (revisar «Información del negocio»)")
    return cambios


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--salida", required=True)
    ap.add_argument("--anterior")
    a = ap.parse_args()
    os.makedirs(a.salida, exist_ok=True)
    datos = recolectar()
    if not datos["productos"]:
        sys.exit("La API no devolvió productos: no se escribe nada.")
    with open(os.path.join(a.salida, "datos.json"), "w") as f:
        json.dump(datos, f, ensure_ascii=False, indent=1)
    with open(os.path.join(a.salida, "informacion.md"), "w") as f:
        f.write(md_informacion(datos))
    with open(os.path.join(a.salida, "catalogo.md"), "w") as f:
        f.write(md_catalogo(datos))
    cambios = []
    if a.anterior and os.path.exists(a.anterior):
        cambios = md_cambios(json.load(open(a.anterior)), datos)
        with open(os.path.join(a.salida, "cambios.md"), "w") as f:
            f.write("\n".join(f"- {c}" for c in cambios) if cambios else "Sin cambios.")
    print(f"{len(datos['productos'])} productos, {len(datos['envios'])} países, {len(cambios)} cambios.")


if __name__ == "__main__":
    main()
