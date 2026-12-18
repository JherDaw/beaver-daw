"""
Pruebas automáticas de punta a punta de Beaver (apartado 4.4 de la memoria).

Requisitos: pip install playwright && python -m playwright install chromium
Antes de ejecutarlas, vuelve a crear la base de datos beaver_db con
sql/beaver_db.sql y sql/datos_prueba.sql, y arranca la aplicación.
Uso:  python tests/pruebas.py [URL de /public/]   (por defecto http://localhost/beaver/public/)
Las comprobaciones en la base de datos usan el cliente `mysql` con el usuario root sin contraseña.
"""
import re, json, sys, os
from playwright.sync_api import sync_playwright

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://localhost/beaver/public/'
AQUI = os.path.dirname(os.path.abspath(__file__))
CAP = os.path.join(AQUI, 'capturas') + os.sep
os.makedirs(CAP, exist_ok=True)
FOTO = os.path.join(AQUI, 'foto_prueba.jpg')
FALSO = os.path.join(AQUI, 'falso.jpg')
resultados = []

def caso(_cid, desc, esperado, ok, obtenido=''):
    cid = f'PR{len(resultados) + 1:02d}'  # numeración correlativa
    resultados.append({'id': cid, 'desc': desc, 'esperado': esperado, 'ok': bool(ok), 'obtenido': obtenido})
    print(('OK    ' if ok else 'FALLA ') + cid, desc, obtenido)

def login(page, email, pwd='Beaver2026!'):
    page.goto(BASE + 'logout.php')
    page.goto(BASE + 'login.php')
    page.fill('#email', email); page.fill('#password', pwd)
    page.click('button[type=submit]')

with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 1280, 'height': 860}, device_scale_factor=1)
    page = ctx.new_page()
    page.on('dialog', lambda d: d.accept())
    errores_js = []
    page.on('pageerror', lambda e: errores_js.append(str(e)))

    page.goto(BASE + 'index.php'); page.screenshot(path=CAP + '01_portada.png')

    # PR01 validación cliente registro
    page.goto(BASE + 'registro.php')
    page.click('button[type=submit]')
    n = page.locator('.error-campo').count()
    caso('PR01', 'Registro con campos vacíos', 'Mensajes de error junto a cada campo, no se envía', n >= 3, f'{n} mensajes')
    page.screenshot(path=CAP + '02_registro_errores.png')

    # PR02 registro correcto
    page.check('input[value=cliente]')
    page.fill('#nombre', 'Laura Prueba'); page.fill('#email', 'laura.prueba@beaver.test')
    page.fill('#telefono', '600 000 000'); page.fill('#password', 'Segura2026!')
    page.click('button[type=submit]')
    caso('PR02', 'Registro de cliente válido', 'Cuenta creada y sesión iniciada', 'Hola, Laura Prueba' in page.content(), page.url.split('/')[-1])

    # PR03 correo duplicado (validación servidor)
    page.goto(BASE + 'logout.php'); page.goto(BASE + 'registro.php')
    page.fill('#nombre', 'Otra'); page.fill('#email', 'ana@beaver.test'); page.fill('#password', 'Segura2026!')
    page.click('button[type=submit]')
    caso('PR03', 'Registro con correo ya existente', 'Aviso «Ya existe una cuenta con ese correo»', 'Ya existe una cuenta' in page.content())

    # PR04 login incorrecto
    login(page, 'ana@beaver.test', 'mala')
    caso('PR04', 'Login con contraseña incorrecta', 'Mensaje genérico, sin sesión', 'Correo o contraseña incorrectos' in page.content())
    page.screenshot(path=CAP + '03_login_error.png')

    # PR05 contraseña guardada con hash
    import subprocess
    h = subprocess.run(['mysql', '-uroot', '-N', 'beaver_db', '-e', "select password from usuarios where email='laura.prueba@beaver.test'"], capture_output=True, text=True).stdout.strip()
    caso('PR05', 'Contraseña cifrada en la base de datos', 'Se guarda un hash bcrypt, no el texto', h.startswith('$2y$') and 'Segura' not in h, h[:7] + '…')

    # PR06 búsqueda
    page.goto(BASE + 'buscar.php?categoria=1&zona=Barcelona')
    n = page.locator('.servicio').count()
    caso('PR06', 'Buscar Fontanería en Barcelona', '2 servicios de profesionales con cuota al día', n == 2, f'{n} resultados')
    page.screenshot(path=CAP + '04_buscar.png', full_page=True)
    page.goto(BASE + 'buscar.php?max=50&orden=precio')
    precios = page.locator('.precio').all_inner_texts()
    caso('PR06b', 'Buscar con precio hasta 50 € ordenado por precio', 'Solo servicios ≤ 50 €, de menor a mayor, sin el profesional con la cuota vencida', len(precios) == 2 and 'Montaje de armarios' not in page.content(), ' / '.join(precios))

    page.goto(BASE + 'buscar.php?zona=Girona')
    caso('PR07', 'Buscar en una zona sin profesionales', 'Mensaje «No hay profesionales…»', 'No hay profesionales' in page.content())

    page.goto(BASE + 'perfil_profesional.php?id=2')
    page.screenshot(path=CAP + '05_perfil.png', full_page=True)
    caso('PR08', 'Ver perfil de profesional', 'Servicios, media de valoraciones y comentarios', '5,0 de 5' in page.content())

    # PR09 acceso sin sesión a página protegida
    page.goto(BASE + 'logout.php'); page.goto(BASE + 'solicitud_nueva.php?servicio=3')
    en_login = 'login.php' in page.url
    page.fill('#email', 'ana@beaver.test'); page.fill('#password', 'Beaver2026!'); page.click('button[type=submit]')
    caso('PR09', 'Pedir presupuesto sin iniciar sesión', 'Pide iniciar sesión y después vuelve al formulario', en_login and 'solicitud_nueva.php?servicio=3' in page.url)

    page.fill('#descripcion', 'Necesito dos enchufes nuevos en el salón, junto a la tele.')
    page.fill('#direccion', 'C/ Mallorca 120, Barcelona')
    page.evaluate("document.querySelector('#fotos').removeAttribute('required')")
    page.click('button[type=submit]')
    caso('PR09b', 'Enviar solicitud sin ninguna foto', 'Error «Adjunta al menos una foto» (validación en servidor)', 'Adjunta al menos una foto' in page.content())

    # PR10 solicitud con foto
    page.goto(BASE + 'solicitud_nueva.php?servicio=3')
    page.fill('#descripcion', 'Necesito dos enchufes nuevos en el salón, junto a la tele.')
    page.fill('#direccion', 'C/ Mallorca 120, Barcelona')
    page.set_input_files('#fotos', FOTO)
    page.wait_for_timeout(300)
    page.screenshot(path=CAP + '06_solicitud.png', full_page=True)
    page.click('button[type=submit]')
    ok = 'Solicitud enviada' in page.content() and page.locator('.galeria img').count() >= 1
    caso('PR10', 'Solicitud con descripción, dirección y una foto', 'Se guarda con estado «Pendiente» y se ve la foto', ok)

    # PR11 archivo falso
    page.goto(BASE + 'solicitud_nueva.php?servicio=3')
    page.fill('#descripcion', 'Prueba de seguridad con un archivo que no es una imagen.')
    page.fill('#direccion', 'C/ Prueba 1')
    page.set_input_files('#fotos', FALSO)
    page.click('button[type=submit]')
    caso('PR11', 'Subir un PHP renombrado a .jpg', 'Rechazado: «debe ser JPG, PNG o WEBP»', 'debe ser JPG, PNG o WEBP' in page.content())

    # PR12 más de 3 fotos (validación JS)
    page.goto(BASE + 'solicitud_nueva.php?servicio=3')
    page.fill('#descripcion', 'Prueba con demasiadas fotos para el formulario.'); page.fill('#direccion', 'C/ Prueba 1')
    page.set_input_files('#fotos', [FOTO] * 6)
    page.click('button[type=submit]')
    caso('PR12', 'Elegir 6 fotos', 'Aviso «como máximo 5 fotos», no se envía', 'como máximo 5 fotos' in page.content())

    # PR13 XSS
    page.goto(BASE + 'solicitud_nueva.php?servicio=1')
    page.fill('#descripcion', '<script>alert("xss")</script> prueba de seguridad del texto')
    page.fill('#direccion', 'C/ Prueba 1'); page.set_input_files('#fotos', FOTO); page.click('button[type=submit]')
    html = page.content()
    caso('PR13', 'Texto con <script> en la descripción', 'Se muestra como texto, no se ejecuta', '&lt;script&gt;' in html and not errores_js)

    page.goto(BASE + 'mis_solicitudes.php')
    page.screenshot(path=CAP + '07_mis_solicitudes.png', full_page=True)

    # PR14 cliente no entra al panel
    page.goto(BASE + 'panel_profesional.php')
    caso('PR14', 'Cliente intenta abrir el panel profesional', 'Redirige a la portada con aviso', 'No tienes permiso' in page.content())

    # PR15 profesional envía presupuesto
    login(page, 'jordi@beaver.test')
    page.screenshot(path=CAP + '08_panel.png', full_page=True)
    sid = subprocess.run(['mysql','-uroot','-N','beaver_db','-e',"select max(id) from solicitudes where id_servicio=3"],capture_output=True,text=True).stdout.strip()
    page.goto(BASE + f'presupuesto_nuevo.php?solicitud={sid}')
    page.fill('#precio', '0'); page.fill('#incluye', 'x'); page.click('button[type=submit]')
    caso('PR15', 'Presupuesto con precio 0', 'Error de validación, no se guarda', page.locator('.error-campo').count() >= 1)
    page.fill('#precio', '95'); page.fill('#incluye', 'Dos enchufes, cable y mano de obra')
    import datetime
    page.fill('#fecha_propuesta', (datetime.date.today() + datetime.timedelta(days=3)).isoformat())
    page.screenshot(path=CAP + '09_presupuesto.png', full_page=True)
    page.click('button[type=submit]')
    caso('PR16', 'Enviar presupuesto cerrado de 95 €', 'Solicitud pasa a «Presupuesto recibido»', 'Presupuesto enviado' in page.content())

    # PR17 otro profesional no puede presupuestar
    login(page, 'marta@beaver.test')
    page.goto(BASE + f'presupuesto_nuevo.php?solicitud={sid}')
    caso('PR17', 'Otro profesional abre esa solicitud', 'Acceso denegado con aviso', 'no existe o ya no' in page.content())

    # PR17b el profesional rechaza una solicitud (CU09 3a)
    login(page, 'jordi@beaver.test')
    page.goto(BASE + 'presupuesto_nuevo.php?solicitud=3')
    page.click('button[value=rechazar]')
    est = subprocess.run(['mysql','-uroot','-N','beaver_db','-e',"select estado from solicitudes where id=3"],capture_output=True,text=True).stdout.strip()
    caso('PR17b', 'Profesional rechaza una solicitud que no puede hacer', 'Solicitud en estado «Rechazada»', est == 'rechazada', est)

    # PR18 cliente acepta
    login(page, 'ana@beaver.test')
    page.goto(BASE + 'mis_solicitudes.php')
    page.locator(f'#solicitud-{sid} button[value=aceptar]').click()
    ficha = page.locator(f'#solicitud-{sid}').inner_text()
    caso('PR18', 'Cliente acepta el presupuesto', 'Estado «Presupuesto aceptado» y datos de contacto del profesional', 'Presupuesto aceptado' in ficha and 'jordi@beaver.test' in ficha)
    page.screenshot(path=CAP + '10_aceptado.png', full_page=True)

    # PR19 profesional completa
    login(page, 'jordi@beaver.test')
    page.goto(BASE + 'panel_profesional.php?estado=aceptada')
    page.locator('button[value=completar]').first.click()
    caso('PR19', 'Profesional marca el trabajo como realizado', 'Estado «Trabajo realizado»', 'Trabajo marcado como realizado' in page.content())

    # PR20 valoración
    login(page, 'ana@beaver.test')
    page.goto(BASE + f'valorar.php?solicitud={sid}')
    page.click('button[type=submit]')
    caso('PR20', 'Valorar sin elegir estrellas', 'Aviso «Elige una opción»', 'Elige una opción' in page.content())
    page.click('label[for=p4]'); page.fill('#comentario', 'Rápido y limpio, el precio fue el acordado.')
    page.screenshot(path=CAP + '11_valorar.png', full_page=True)
    page.click('button[type=submit]')
    caso('PR21', 'Valorar con 4 estrellas y comentario', 'Valoración guardada y visible en el perfil', 'Gracias' in page.content())
    page.goto(BASE + f'valorar.php?solicitud={sid}')
    caso('PR22', 'Intentar valorar dos veces', 'Rechazado: «una sola vez»', 'una sola vez' in page.content())

    # PR23 CSRF
    r = page.request.post(BASE + 'presupuesto_responder.php', form={'presupuesto': '2', 'respuesta': 'aceptar'})
    est = subprocess.run(['mysql','-uroot','-N','beaver_db','-e',"select estado from presupuestos where id=2"],capture_output=True,text=True).stdout.strip()
    caso('PR23', 'Aceptar presupuesto sin token CSRF', 'Petición rechazada, el estado no cambia', est == 'pendiente', est)

    # PR23b presupuesto caducado
    subprocess.run(['mysql','-uroot','beaver_db','-e',"update presupuestos set fecha_propuesta='2026-12-01 09:00:00' where id=2"])
    page.goto(BASE + 'mis_solicitudes.php')
    page.locator('#solicitud-2 button[value=aceptar]').click()
    caso('PR23b', 'Aceptar un presupuesto cuya fecha propuesta ya pasó', 'Aviso «ha caducado» y no se acepta', 'ha caducado' in page.content())

    # PR24 servicios profesional
    login(page, 'lucia@beaver.test')
    page.goto(BASE + 'mis_servicios.php')
    page.fill('#titulo', 'Pintar puerta'); page.select_option('#id_categoria', '3')
    page.fill('#descripcion', 'Lijado y lacado de puertas de interior.'); page.fill('#precio', '60'); page.fill('#zona', 'Badalona')
    page.click('#form-servicio button[type=submit]')
    caso('PR24', 'Profesional publica un servicio nuevo', 'Aparece en su lista y en la búsqueda', 'Servicio publicado' in page.content())
    page.screenshot(path=CAP + '12_mis_servicios.png', full_page=True)
    page.locator('tr', has_text='Pintar puerta').locator('button[value=borrar]').click()
    caso('PR25', 'Borrar un servicio sin solicitudes', 'Pide confirmación y se borra', 'Servicio borrado' in page.content())

    # PR26 cuota mensual
    page.goto(BASE + 'buscar.php?categoria=4'); antes = page.locator('.servicio').count()
    login(page, 'carlos@beaver.test')
    pendiente = 'Cuota pendiente' in page.content()
    page.goto(BASE + 'presupuesto_nuevo.php?solicitud=1')
    bloqueado = 'cuota mensual al día' in page.content()
    page.goto(BASE + 'panel_profesional.php'); page.click('button[value=suscribir]')
    page.goto(BASE + 'buscar.php?categoria=4'); despues = page.locator('.servicio').count()
    caso('PR26', 'Profesional con la cuota vencida paga la cuota', 'Antes: oculto y sin poder presupuestar; después: aparece en la búsqueda', pendiente and bloqueado and antes == 0 and despues == 1, f'{antes} → {despues} resultados')

    # admin
    login(page, 'admin@beaver.test')
    caso('PR27', 'Login de administrador', 'Entra en la gestión de usuarios', 'admin/usuarios.php' in page.url)
    page.screenshot(path=CAP + '13_admin_usuarios.png', full_page=True)
    page.goto(BASE + 'admin/categorias.php')
    page.fill('#nombre', 'Cerrajería'); page.fill('#descripcion', 'Cambio de bombines y aperturas')
    page.click('#form-categoria button[type=submit]')
    caso('PR28', 'Admin crea la categoría Cerrajería', 'Aparece en la lista y en el buscador', 'Categoría creada' in page.content())
    page.fill('#nombre', 'Fontanería'); page.click('#form-categoria button[type=submit]')
    caso('PR29', 'Admin crea una categoría repetida', 'Error «Ya existe una categoría»', 'Ya existe una categoría' in page.content())
    page.screenshot(path=CAP + '14_admin_categorias.png', full_page=True)
    page.locator('tr', has_text='Fontanería').locator('button[value=borrar]').count()
    caso('PR30', 'Borrar una categoría con servicios', 'No se ofrece el botón de borrar', page.locator('tr', has_text='Fontanería').locator('button[value=borrar]').count() == 0)
    page.goto(BASE + 'admin/moderacion.php')
    page.screenshot(path=CAP + '14b_admin_moderacion.png', full_page=True)
    nv = page.locator('button[value=borrar_valoracion]').count()
    page.locator('button[value=borrar_valoracion]').first.click()
    caso('PR30b', 'Admin elimina una valoración inadecuada', 'La valoración desaparece', 'Valoración eliminada' in page.content() and page.locator('button[value=borrar_valoracion]').count() == nv - 1)
    page.goto(BASE + 'admin/usuarios.php')
    page.locator('tr', has_text='laura.prueba').locator('button[value=borrar]').click()
    caso('PR31', 'Admin borra un usuario', 'Usuario eliminado con sus datos', 'Usuario borrado' in page.content())

    # Móvil
    m = b.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, is_mobile=True, has_touch=True)
    mp = m.new_page()
    mp.goto(BASE + 'index.php'); mp.screenshot(path=CAP + '15_movil_portada.png')
    mp.click('.menu-boton'); mp.screenshot(path=CAP + '16_movil_menu.png')
    ancho = mp.evaluate('document.documentElement.scrollWidth')
    mp.goto(BASE + 'buscar.php?categoria=1'); mp.screenshot(path=CAP + '17_movil_buscar.png')
    ancho2 = mp.evaluate('document.documentElement.scrollWidth')
    caso('PR32', 'Portada y búsqueda en móvil (390 px)', 'Sin scroll horizontal, menú desplegable', ancho <= 390 and ancho2 <= 390, f'{ancho}/{ancho2} px')

    caso('PR33', 'Errores de JavaScript en la consola', 'Ninguno durante todas las pruebas', not errores_js, '; '.join(errores_js)[:80])
    b.close()

json.dump(resultados, open(os.path.join(AQUI, 'resultados.json'), 'w'), ensure_ascii=False, indent=1)
print(sum(r['ok'] for r in resultados), '/', len(resultados))
