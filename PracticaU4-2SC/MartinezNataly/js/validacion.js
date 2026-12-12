document.addEventListener('DOMContentLoaded', function () {
    const formulario = document.querySelector('form');
    
    if (formulario) {
        const inputs = formulario.querySelectorAll('input, select');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validarCampo(this);
            });
            input.addEventListener('change', function() {
                validarCampo(this);
            });
        });

        function validarCampo(campo) {
            campo.classList.remove('is-invalid', 'is-valid', 'is-invalid-input', 'invalid', 'valid');
            
            if (!campo.checkValidity()) {
                campo.classList.add('is-invalid'); // Bootstrap
                campo.classList.add('is-invalid-input'); // Foundation
                campo.classList.add('invalid'); // Materialize
                
                const errorSpan = campo.parentElement.querySelector('.form-error');
                if(errorSpan) errorSpan.style.display = 'block';
            } else {
                campo.classList.add('is-valid'); 
                campo.classList.add('valid'); 
                
                const errorSpan = campo.parentElement.querySelector('.form-error');
                if(errorSpan) errorSpan.style.display = 'none';
            }
        }

        const fotoInput = document.getElementById('foto');
        const videoInput = document.getElementById('video');

        if (fotoInput) {
            fotoInput.addEventListener('change', function() {
                const preview = document.getElementById('foto-preview');
                preview.innerHTML = ''; 
                if (this.files && this.files[0]) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(this.files[0]);
                    img.style.maxWidth = '100%';
                    img.style.maxHeight = '250px';
                    img.style.borderRadius = '8px';
                    img.style.marginTop = '10px';
                    img.style.border = '2px solid #f2cdd3';
                    preview.appendChild(img);
                }
            });
        }

        if (videoInput) {
            videoInput.addEventListener('change', function() {
                const preview = document.getElementById('video-preview');
                preview.innerHTML = '';
                this.setCustomValidity('');
                if (this.files && this.files[0]) {
                    const maximoVideo = 40 * 1024 * 1024;
                    if (this.files[0].size > maximoVideo) {
                        this.setCustomValidity('El video no puede superar los 40 MB.');
                        preview.textContent = 'El video no puede superar los 40 MB.';
                        preview.classList.add('mensaje-error');
                        validarCampo(this);
                        return;
                    }

                    const vid = document.createElement('video');
                    vid.src = URL.createObjectURL(this.files[0]);
                    vid.controls = true;
                    vid.style.maxWidth = '100%';
                    vid.style.maxHeight = '250px';
                    vid.style.borderRadius = '8px';
                    vid.style.marginTop = '10px';
                    vid.style.border = '2px solid #f2cdd3';
                    preview.appendChild(vid);
                    preview.classList.remove('mensaje-error');
                }
            });
        }

        formulario.addEventListener('submit', function (event) {
            event.preventDefault(); 

            inputs.forEach(input => validarCampo(input));

            if (!formulario.checkValidity()) {
                return;
            }

            const nombre = document.getElementById('nombre').value;
            const correo = document.getElementById('correo').value;
            const celular = document.getElementById('celular').value;
            const fecha = document.getElementById('fecha').value;
            const paisSelect = document.getElementById('pais');
            const paisTexto = paisSelect.options[paisSelect.selectedIndex].text;
            
            const nombreFoto = fotoInput.files.length > 0 ? fotoInput.files[0].name : 'Ninguna';
            const nombreVideo = videoInput.files.length > 0 ? videoInput.files[0].name : 'Ninguno';
            const escaparHtml = valor => String(valor).replace(/[&<>"']/g, caracter => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[caracter]));

            const resultado = document.getElementById('resultadoFormulario');
            resultado.innerHTML = `
                <h3>Datos enviados</h3>
                <p><strong>Nombre:</strong> ${escaparHtml(nombre)}</p>
                <p><strong>Correo:</strong> ${escaparHtml(correo)}</p>
                <p><strong>Celular:</strong> ${escaparHtml(celular)}</p>
                <p><strong>Fecha de nacimiento:</strong> ${escaparHtml(fecha)}</p>
                <p><strong>País:</strong> ${escaparHtml(paisTexto)}</p>
                <p><strong>Foto:</strong> ${escaparHtml(nombreFoto)}</p>
                <p><strong>Video:</strong> ${escaparHtml(nombreVideo)}</p>
            `;
            resultado.hidden = false;
        });

        formulario.addEventListener('reset', function() {
            window.setTimeout(function() {
                document.getElementById('foto-preview').innerHTML = '';
                document.getElementById('video-preview').innerHTML = '';
                document.getElementById('resultadoFormulario').hidden = true;
                inputs.forEach(input => {
                    input.classList.remove('is-invalid', 'is-valid', 'is-invalid-input', 'invalid', 'valid');
                    input.setCustomValidity('');
                });
            }, 0);
        });
    }
});