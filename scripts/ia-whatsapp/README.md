# IA de WhatsApp: datos en vivo

Rama de datos (no se fusiona a main). Cada lunes una tarea programada:

1. Corre `python3 scripts/ia-whatsapp/catalogo_ia.py --salida /tmp/ia --anterior scripts/ia-whatsapp/datos.json`.
2. Reemplaza en el documento "IA de WhatsApp – FatherMotoSport" las secciones
   "Información del negocio: envíos y pagos" y "Catálogo con precios" con `informacion.md` y `catalogo.md`.
3. Guarda `datos.json` nuevo en esta rama (commit) para la comparación de la semana siguiente.
4. Avisa a Gerson qué cambió (`cambios.md`) para que lo pegue en la app WhatsApp Business.

Solo lee la API pública de la tienda; no modifica la web ni el panel.
