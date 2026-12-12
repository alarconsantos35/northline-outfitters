# Bitácora técnica — Northline Outfitters (en español)

Notas de apoyo para repasar con el sitio abierto al lado — no es la entrega
formal (esa es `docs/solution-document.pdf`, en inglés).

---

## 1. Cambios de configuración (base de datos, no archivos)

- **"Coming Soon" desactivado** — todo el sitio mostraba un placeholder a
  visitantes y crawlers. `wp option update woocommerce_coming_soon "no"`.
- **Portada corregida** — mostraba el blog en vez del Shop.
  `show_on_front`/`page_on_front` apuntando a la página Shop, en vez de un
  plugin o landing custom — es un ajuste nativo, no hace falta más.
- **PayPal Sandbox conectado** — ver sección 4.
- **Pay Later y Venmo desactivados** — el checkout se quedaba congelado en
  todos los navegadores/tamaños. Apagar el toggle en vez de parchar el
  plugin (prohibido tocar código de terceros, y ninguno de los dos métodos
  aplica a esta tienda).
- **Yoast SEO instalado** — no había meta description, sitemap ni Open
  Graph en ningún lado. Más simple y escalable que escribir etiquetas a
  mano por página.
- **`robots.txt` físico creado** — el virtual de WordPress daba 404; un
  archivo real es más simple y no depende de que WordPress lo intercepte.
- **Elementor eliminado** — instalado pero sin usar en ninguna página real
  (confirmado vía `_elementor_edit_mode`); el tema no depende de él.
- **Limpieza de plugins/temas por defecto** — Akismet, Hello, los Twenty
  Twenty-*, Ipsum, WordPress Importer: nada sin uso debería quedar
  instalado.

---

## 2. Child theme — `hello-elementor-child/`

Único lugar con cambios visuales/CSS. El tema padre nunca se tocó.

- **`functions.php`** — filtro `hello_elementor_skip_link_url` para que el
  "saltar al contenido" apunte al landmark real (`#main`, o `#content` en
  Cart/Checkout, que usan otra plantilla) en vez de a un ancla que no
  existe. Se usó el filtro que el propio tema padre ya expone — editar su
  `header.php` directamente hubiera roto la regla de "no tocar el tema
  padre" y se perdería en la próxima actualización.
- **`style.css`** — color de precios/"Sale" de WooCommerce
  (`#958e09`, 3.41:1) no pasa WCAG AA (mínimo 4.5:1); cambiado a `#6b6600`
  (~6:1). Los selectores copian la especificidad de WooCommerce porque un
  intento más simple perdía el empate de CSS contra sus propias reglas.
  Se evitó `!important` por ser frágil de mantener.

---

## 3. Plugin propio — `northline-base/`

Lógica de negocio no visual, separada del tema para que sobreviva un
cambio de tema en los próximos 3 sitios.

- **`setup.php`** — soporte base de WordPress/WooCommerce. Va en el plugin
  y no en el child theme para que no se pierda si cambia el tema.
- **`accessibility.php`** — alt text por defecto (título del archivo) si
  una imagen se sube sin él.
- **`seo.php`** — meta description mínima de respaldo, solo si Yoast no
  está activo (`WPSEO_VERSION` como guarda contra duplicados).
- **`analytics.php`** — GA4 directo en `wp_head`, excluye admins logueados.
  Se descartó Google Tag Manager por ser una capa de más para una sola
  necesidad de tracking.

---

## 4. El bug de conexión de PayPal (80 vs 82 caracteres)

Conectar la cuenta sandbox desde el botón de WooCommerce fallaba con un
error genérico. Causa real, encontrada leyendo el código del plugin
(`AuthenticationRestEndpoint.php`): el endpoint valida el Client ID con un
`maxLength: 80` hardcodeado, pero el ID real de sandbox tiene 82
caracteres — bug del plugin, no de la configuración.

Se resolvió una sola vez con un script desechable vía `wp-cli eval-file`
que sube ese límite temporalmente y repite la misma petición que manda el
botón "Connect". No está en el repo porque no es una corrección
permanente — es un workaround puntual para no tocar los archivos del
plugin, que sigue teniendo el bug.

---

## 5. Pruebas cross-browser / cross-viewport

Chrome y Edge × 3 tamaños (móvil/tablet/escritorio) × 4 páginas
(Shop/Producto/Carrito/Checkout) = 24 capturas en
`docs/evidence/cross-browser/`. En las 24 combinaciones el checkout se
quedaba congelado — mismo bug de `localhost` del client-token de PayPal
que llevó a desactivar Pay Later (confirmado también con `curl` directo a
la API de PayPal).

---

## 6. Higiene del repositorio

`.gitignore` solo trackea `hello-elementor-child/`, `northline-base/` y
`docs/`. Todo lo demás (core, tema padre, plugins de terceros,
`wp-config.php`) queda afuera — versionar el sitio completo mezclaría
código propio con instalaciones oficiales y arriesgaría subir secretos.

---

## 7. Qué se descartó y por qué

| Se consideró | Se descartó porque |
|---|---|
| Mercado Pago como pasarela | Su sandbox exige verificación con teléfono formato Argentina; la cuenta vendedora es de Bolivia — bloqueo real de la plataforma |
| Gateway de pago propio | Ya hay un plugin oficial gratuito con sandbox |
| Parchear el plugin de PayPal | Prohibido tocar código de terceros |
| Mantener Elementor instalado | Sin uso real — plugin injustificado |
| Google Tag Manager | Una sola necesidad de analytics no lo justifica |
| Lógica reutilizable en el child theme | Se perdería si el cliente cambia de tema |
| Versionar el sitio completo en Git | Mezclaría código propio con terceros, riesgo de subir secretos |
