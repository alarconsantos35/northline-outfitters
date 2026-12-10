# Bitácora técnica — Northline Outfitters (en español)

Todo lo que se hizo, por qué, y qué otras opciones había sobre la mesa.
Pensado para repasar con el sitio abierto al lado, no para entregar (la
entrega formal en inglés es `Northline-Outfitters-Solution-Document.pdf`).

---

## 1. Cambios de configuración (no son archivos, viven en la base de datos)

### Desactivar "Coming Soon" de WooCommerce

**Qué pasaba:** todo el sitio mostraba un placeholder genérico a cualquier
visitante y a los crawlers, incluido Google. Se detectó pidiendo la portada
con `curl` sin cookies de sesión y viendo que devolvía el texto "Great
things are on the horizon" en vez de la tienda real.

**Cómo se arregló:** `wp option update woocommerce_coming_soon "no"`.

**Otras opciones que había:** se podría haber dejado así si realmente era
intencional (por ejemplo, si el cliente no quería anunciar la tienda
todavía) y solo dar acceso temporal a las herramientas de auditoría. Pero
nada en el enunciado sugería que debía estar oculta, así que desactivarla
fue lo razonable.

### Corregir la portada (mostraba el blog, no la tienda)

**Qué pasaba:** WordPress por defecto muestra los últimos posts del blog en
la portada, no la página de Shop.

**Cómo se arregló:** `wp option update show_on_front "page"` +
`page_on_front` apuntando al ID de la página Shop.

**Otras opciones:** se pudo usar un plugin de "página de inicio" o crear una
página custom con Elementor como landing, pero eso hubiera sido construir
algo que el sitio ya resuelve con un ajuste nativo de WordPress — justo lo
que el enunciado pide evitar (no reinventar con código lo que la plataforma
ya resuelve).

### Conectar PayPal Sandbox

Ver sección 4, es más larga y tiene su propio apartado.

### Desactivar "Pay Later" y Venmo

**Qué pasaba:** el checkout se quedaba congelado en una pantalla de carga en
todos los navegadores/tamaños probados.

**Cómo se arregló:** WooCommerce → Pagos → PayPal Payments → Payment
Methods, apagar los toggles de Pay Later y Venmo.

**Otras opciones:** se pudo intentar parchear el plugin para que ese widget
fallara en silencio sin tumbar todo el checkout, pero eso es modificar
código de un plugin de terceros (prohibido por el enunciado) para resolver
un problema de un widget que esta tienda ni siquiera necesita. Apagarlo fue
la opción más simple y correcta.

### Instalar y configurar Yoast SEO

**Qué pasaba:** no había meta description en ninguna página, ni sitemap, ni
Open Graph.

**Cómo se arregló:** `wp plugin install wordpress-seo --activate`, más
configurar el tagline del sitio y la meta description de la página Shop
desde el propio panel de Yoast.

**Otras opciones:** escribir las etiquetas a mano en cada plantilla, pero
eso no escala (hay que repetirlo en cada página nueva) y Yoast ya trae
sitemap y Open Graph gratis, que el enunciado tampoco pedía explícitamente
pero suma valor sin costo.

### Crear un `robots.txt` físico

**Qué pasaba:** WordPress genera un robots.txt "virtual" (no es un archivo
real), y en este sitio devolvía 404 en vez de servirlo.

**Cómo se arregló:** se creó el archivo físico en la raíz del sitio,
apuntando al sitemap de Yoast.

**Otras opciones:** depurar por qué el virtual fallaba (podría ser una regla
de reescritura de Apache/.htaccess interfiriendo), pero un archivo físico es
más simple y 100% confiable — no depende de que WordPress intercepte la
petición correctamente.

### Quitar Elementor (el plugin del editor visual)

**Qué pasaba:** estaba instalado pero ninguna página real lo usaba — se
confirmó revisando el meta `_elementor_edit_mode` en cada página y producto,
y el único resultado era el "Default Kit" interno de Elementor, no
contenido real.

**Cómo se arregló:** `wp plugin delete elementor`.

**Otras opciones:** se pudo mantener instalado "por si se necesita después",
o usarlo para construir una portada custom con un hero banner. Se decidió
quitarlo porque el enunciado penaliza explícitamente "plugins
injustificados", y no había ninguna página que realmente lo necesitara. El
tema Hello Elementor no depende del plugin para funcionar (se verificó
revisando su `functions.php`, sin ninguna comprobación de dependencia), así
que quitar el plugin no afecta el requisito de "tema + child theme".

### Limpieza de plugins/temas por defecto sin usar

Se borraron Akismet, Hello (plugin), los temas Twenty Twenty-Three/Four/Five
e Ipsum, y WordPress Importer (ya había cumplido su función de traer los
productos de muestra). Misma lógica que con Elementor: nada que no se use
debería quedar instalado.

---

## 2. Child theme — `wp-content/themes/hello-elementor-child/`

Es el único lugar donde vive cualquier cambio visual/CSS. Nunca se tocó el
tema padre (`hello-elementor`) directamente.

### `functions.php`

Dos cosas:

1. Un filtro (`hello_elementor_skip_link_url`) que cambia a dónde apunta el
   enlace "saltar al contenido" (usado por teclado y lectores de pantalla).
   Apuntaba a `#content`, que no existe en el HTML renderizado; el
   contenedor real tiene `id="main"`. Se encontró leyendo el `header.php`
   del tema padre y viendo que ya expone ese filtro — no hizo falta tocar
   el archivo del tema padre para nada.
2. El `wp_enqueue_scripts` estándar que carga el `style.css` del child
   theme (sin esto, el archivo existe pero el navegador nunca lo pide).

**Otras opciones para el skip-link:** se pudo editar directamente el
`header.php` del tema padre, pero eso rompe la regla de "no tocar el tema
padre" y además se perdería en la próxima actualización del tema. Usar el
filtro que el propio tema ya expone es la forma correcta y la que sobrevive
a actualizaciones.

### `style.css`

Sobreescribe el color de precios y etiquetas "Sale" de WooCommerce. El color
por defecto (`#958e09`) tiene un contraste de 3.41:1 contra fondo blanco; el
mínimo que exige WCAG AA es 4.5:1. Se cambió a `#6b6600`, que da ~6:1.

Los selectores CSS copian exactamente los selectores compuestos que usa
WooCommerce (`ul.products li.product .price`, etc.) porque un primer intento
más simple (`.price { color: #6b6600 }`) perdía contra las reglas propias de
WooCommerce por especificidad CSS — WooCommerce "ganaba" el empate.

**Otras opciones:** usar `!important` para forzar el color sin preocuparse
por especificidad, pero es una práctica frágil y mal vista (dificulta
mantenimiento futuro); igualar la especificidad es la solución limpia.
También se pudo usar un plugin de "WooCommerce styling", pero sería agregar
una dependencia para tres reglas de CSS.

---

## 3. Plugin propio — `wp-content/plugins/northline-base/`

Todo lo que es lógica de negocio pero **no** visual, para que sea portable a
los otros 3 sitios de clientes sin importar qué tema usen.

### `includes/setup.php`

Declara soporte de `title-tag`, `post-thumbnails` y `woocommerce` — lo
mínimo que cualquier tema necesita para funcionar bien con WooCommerce.

**Otras opciones:** poner esto en el `functions.php` del child theme en vez
del plugin. Se descartó porque si un futuro cliente cambia de tema, este
soporte desaparecería con el tema — en el plugin sobrevive al cambio.

### `includes/accessibility.php`

Si una imagen se sube sin texto alternativo, usa el título del archivo como
alt por defecto, en vez de dejarlo vacío.

**Otras opciones:** exigir manualmente el alt text en cada producto (depende
100% de que el editor no se olvide, poco confiable), o usar un plugin
completo de accesibilidad (demasiado para un solo fallback).

### `includes/seo.php`

Si no hay un plugin de SEO activo (como Yoast), genera una meta description
mínima a partir del extracto de la página. Tiene una guarda
(`defined('WPSEO_VERSION')`) para nunca duplicar la etiqueta de Yoast si
está instalado.

**Otras opciones:** depender 100% de Yoast siempre, pero eso rompe la
portabilidad — un futuro sitio que no instale Yoast se quedaría sin meta
description alguna.

### `includes/analytics.php`

Inserta el script de Google Analytics 4 (`gtag.js`) directamente en
`wp_head`, excluyendo las visitas del propio administrador logueado.

**Otras opciones:** usar Google Tag Manager en vez del snippet directo —
tiene sentido si luego se necesitan más tags (Facebook Pixel, etc.), pero
para una sola necesidad de analytics es una capa de más. Se puede migrar a
GTM después sin drama si hace falta.

---

## 4. El bug de conexión de PayPal (80 vs 82 caracteres)

**Qué pasaba:** conectar la cuenta sandbox desde el botón normal de
WooCommerce fallaba con un error genérico.

**Cómo se diagnosticó:** se leyó el código fuente del plugin
(`AuthenticationRestEndpoint.php`) y se encontró que el endpoint REST
valida el campo `clientId` con `minLength`/`maxLength: 80` hardcodeado —
pero el Client ID real de la cuenta sandbox tiene 82 caracteres. Es un bug
del plugin, no de la configuración.

**Cómo se arregló:** un script de PHP de un solo uso
(`ppcp_connect2.php`, nunca en el repo), ejecutado con
`wp-cli eval-file` directamente contra WordPress (sin pasar por el
navegador). El script engancha temporalmente el filtro `rest_endpoints`
para subir ese límite a 200 caracteres, y luego llama `rest_do_request()`
simulando la misma petición que el botón "Connect" manda. Una vez que
PayPal responde y WooCommerce guarda el merchant ID y los tokens en su
propia configuración, la conexión queda hecha — el script no se vuelve a
necesitar.

**Por qué no está en el repo:** no es una corrección permanente del sitio.
Es un parche de una sola ejecución para esquivar un bug de un plugin de
terceros sin tocar sus archivos (regla del enunciado: no modificar plugins
de terceros). El bug sigue ahí; solo se evitó una vez.

**Otras opciones que había:**
- Reportar el bug a los desarrolladores del plugin y esperar un parche
  oficial — correcto a largo plazo, pero no resuelve nada dentro del plazo
  de esta prueba.
- Editar directamente el archivo del plugin para subir el límite —
  más simple de escribir, pero viola la regla de no tocar plugins de
  terceros, y el cambio se perdería en la próxima actualización del plugin.
- Usar una cuenta sandbox con un Client ID que por casualidad tuviera 80
  caracteres o menos — no es algo que se pueda elegir, PayPal genera el ID.

---

## 5. Pruebas cross-browser / cross-viewport

**Qué se hizo:** un script de Playwright que controla Chrome y Edge reales
(no el Chromium de pruebas que trae Playwright por defecto) en 3 tamaños
(375×667 móvil, 768×1024 tablet, 1440×900 escritorio) sobre 4 páginas
(Shop, Producto, Carrito, Checkout) — 24 capturas en total, en
`docs/evidence/cross-browser/`.

**Qué se encontró:** en la primera corrida completa, el checkout se quedaba
congelado en pantalla de carga en las 24 combinaciones. Se diagnosticó
leyendo el código del plugin de PayPal y confirmando con `curl` directo a
la API de PayPal que el endpoint de "client token" rechaza el dominio
`localhost` — exactamente el mismo bug que llevó a desactivar Pay Later
(sección 1).

**Otras opciones:** se pudo intentar simular un dominio real con un archivo
`hosts` apuntando `localhost` a un nombre de dominio falso, para ver si
PayPal lo aceptaba igual — no se intentó porque hubiera sido simular una
condición que no se va a dar en producción real (ahí sí habrá un dominio
de verdad), y el objetivo era confirmar la causa, no maquillarla.

---

## 6. Higiene del repositorio

**`.gitignore`:** solo trackea `wp-content/themes/hello-elementor-child/`,
`wp-content/plugins/northline-base/` y `docs/`. Todo lo demás (core de
WordPress, tema padre, plugins de terceros, `wp-config.php`) queda afuera.

**Otras opciones:** versionar todo el sitio completo (más simple de
clonar de una, pero mezcla código propio con instalaciones oficiales de
terceros, dificulta saber qué es "nuestro" y arriesga subir credenciales
por accidente), o usar submódulos de Git para el tema padre y los plugins
(innecesariamente complejo para lo que pide el enunciado: solo el child
theme y código propio).

---

## 7. Resumen rápido: qué se descartó y por qué

| Se consideró | Se descartó porque |
|---|---|
| Mercado Pago como pasarela | Su sandbox exige verificación con teléfono formato Argentina; la cuenta vendedora es de Bolivia — bloqueo real de la plataforma |
| Construir un gateway de pago propio | Ya existe un plugin oficial gratuito con sandbox; reinventarlo es ir contra "usar lo que la plataforma ya resuelve" |
| Parchear el código del plugin de PayPal | Prohibido tocar plugins de terceros; se buscó el workaround más puntual posible |
| Mantener Elementor instalado | No se usaba en ninguna página real — plugin injustificado |
| Google Tag Manager en vez de gtag.js directo | Una sola necesidad de analytics no justifica una capa extra |
| Poner toda la lógica reutilizable en el child theme | Se rompería si un futuro cliente cambia de tema; por eso se separó en el plugin `northline-base` |
| Versionar el sitio completo en Git | Mezclaría código propio con WordPress/plugins de terceros y arriesgaría subir secretos |
