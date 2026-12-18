// JavaScript de Beaver. Todo es una ayuda para el usuario:
// el servidor vuelve a validar siempre los datos (RNF03).

document.addEventListener('DOMContentLoaded', () => {
    validarFormularios();
    previsualizarFotos();
    confirmarAcciones();
    autoenviarSelects();
    menuMovil();
});

/** Validación de los formularios antes de enviarlos. */
function validarFormularios() {
    document.querySelectorAll('form.formulario').forEach((form) => {
        form.addEventListener('submit', (evento) => {
            limpiarErrores(form);
            let valido = true;

            form.querySelectorAll('input[required], textarea[required], select[required], input[minlength], textarea[minlength], input[type=number], input[type=date]').forEach((campo) => {
                if (campo.type === 'radio') return; // los grupos de radio se comprueban abajo
                if (!campo.checkValidity()) {
                    valido = false;
                    marcarError(campo, mensajePara(campo));
                }
            });

            form.querySelectorAll('fieldset').forEach((grupo) => {
                const radios = grupo.querySelectorAll('input[type=radio][required]');
                if (radios.length && ![...radios].some((r) => r.checked)) {
                    valido = false;
                    marcarError(grupo, 'Elige una opción.');
                }
            });

            const fotos = form.querySelector('input[type=file][data-max]');
            if (fotos && fotos.files.length > Number(fotos.dataset.max)) {
                valido = false;
                marcarError(fotos, `Puedes subir como máximo ${fotos.dataset.max} fotos.`);
            } else if (fotos && fotos.dataset.maxMb) {
                const limite = Number(fotos.dataset.maxMb) * 1024 * 1024;
                const grande = [...fotos.files].find((f) => f.size > limite);
                if (grande) {
                    valido = false;
                    marcarError(fotos, `«${grande.name}» pesa más de ${fotos.dataset.maxMb} MB.`);
                }
            }

            if (!valido) {
                evento.preventDefault();
                form.querySelector('.campo--error')?.focus();
            }
        });
    });
}

function mensajePara(campo) {
    const v = campo.validity;
    if (v.valueMissing) return 'Este campo es obligatorio.';
    if (campo.type === 'email' && v.typeMismatch) return 'Escribe un correo válido.';
    if (v.tooShort) return `Mínimo ${campo.minLength} caracteres.`;
    if (v.rangeUnderflow) return `El valor mínimo es ${campo.min}.`;
    if (v.rangeOverflow) return `El valor máximo es ${campo.max}.`;
    if (v.badInput || v.stepMismatch) return 'Escribe un número válido.';
    return 'Revisa este campo.';
}

function marcarError(campo, mensaje) {
    campo.classList.add('campo--error');
    campo.setAttribute('aria-invalid', 'true');
    if (!campo.hasAttribute('tabindex') && campo.tagName === 'FIELDSET') campo.setAttribute('tabindex', '-1');
    const aviso = document.createElement('small');
    aviso.className = 'error-campo';
    aviso.textContent = mensaje;
    campo.insertAdjacentElement('afterend', aviso);
}

function limpiarErrores(form) {
    form.querySelectorAll('.error-campo').forEach((n) => n.remove());
    form.querySelectorAll('.campo--error').forEach((c) => {
        c.classList.remove('campo--error');
        c.removeAttribute('aria-invalid');
    });
}

/** Muestra miniaturas de las fotos elegidas antes de enviarlas. */
function previsualizarFotos() {
    const entrada = document.querySelector('input[type=file][data-max]');
    const caja = document.getElementById('previsualizacion');
    if (!entrada || !caja) return;

    entrada.addEventListener('change', () => {
        caja.innerHTML = '';
        [...entrada.files].forEach((archivo) => {
            const img = document.createElement('img');
            img.alt = archivo.name;
            img.src = URL.createObjectURL(archivo);
            img.onload = () => URL.revokeObjectURL(img.src);
            caja.appendChild(img);
        });
    });
}

/** Pide confirmación antes de borrar. */
function confirmarAcciones() {
    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (evento) => {
            if (!window.confirm(form.dataset.confirmar)) evento.preventDefault();
        });
    });
}

/** Cambia el rol en cuanto se elige en el desplegable (panel de admin). */
function autoenviarSelects() {
    document.querySelectorAll('select[data-autoenviar]').forEach((select) => {
        select.addEventListener('change', () => select.form.submit());
    });
}

/** Abre y cierra el menú en pantallas pequeñas. */
function menuMovil() {
    const boton = document.querySelector('.menu-boton');
    const menu = document.getElementById('menu');
    if (!boton || !menu) return;
    boton.addEventListener('click', () => {
        const abierto = menu.classList.toggle('menu--abierto');
        boton.setAttribute('aria-expanded', String(abierto));
    });
}
