<!DOCTYPE html>
<html lang="es" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso al Sistema | Control y Fiscalización</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* Colores personalizados */
        .bg-verde-institucional {
            background-color: #1E7A52;
        }

        .bg-verde-profundo {
            background-color: #0F4C3A;
        }

        .bg-azul-petroleo {
            background-color: #173F4F;
        }

        .bg-marfil {
            background-color: #F4F1E6;
        }

        .bg-grafito {
            background-color: #202625;
        }

        .bg-gris-claro {
            background-color: #E6EAE7;
        }

        .text-verde-institucional {
            color: #1E7A52;
        }

        .text-verde-profundo {
            color: #0F4C3A;
        }

        .text-azul-petroleo {
            color: #173F4F;
        }

        .text-marfil {
            color: #F4F1E6;
        }

        .text-grafito {
            color: #202625;
        }

        .text-gris {
            color: #66706B;
        }

        .border-verde-institucional {
            border-color: #1E7A52;
        }

        .border-verde-profundo {
            border-color: #0F4C3A;
        }

        .border-azul-petroleo {
            border-color: #173F4F;
        }

        .border-gris-claro {
            border-color: #E6EAE7;
        }

        .hover\:bg-verde-profundo:hover {
            background-color: #0F4C3A;
        }

        .hover\:bg-verde-institucional:hover {
            background-color: #1E7A52;
        }

        /* Colores secundarios del logo */
        .bg-azul-logo {
            background-color: #27A9E0;
        }

        .bg-violeta-logo {
            background-color: #8B7DBB;
        }

        .bg-verde-lima {
            background-color: #8CC63F;
        }

        .bg-amarillo-logo {
            background-color: #FDBD10;
        }

        .bg-naranja-logo {
            background-color: #F7941D;
        }

        .bg-rojo-logo {
            background-color: #F15A24;
        }

        .text-azul-logo {
            color: #27A9E0;
        }

        .text-violeta-logo {
            color: #8B7DBB;
        }

        .text-verde-lima {
            color: #8CC63F;
        }

        .text-amarillo-logo {
            color: #FDBD10;
        }

        .text-naranja-logo {
            color: #F7941D;
        }

        .text-rojo-logo {
            color: #F15A24;
        }

        /* Efecto shimmer para la barra superior */
        @keyframes shimmer {
            0% {
                transform: translateX(-50%);
            }

            100% {
                transform: translateX(50%);
            }
        }

        .animate-shimmer {
            animation: shimmer 3s ease-in-out infinite;
        }

        /* Fondo con degradado institucional */
        .bg-institucional-gradient {
            background: linear-gradient(135deg, #0F4C3A 0%, #17603F 55%, #0B3A2C 100%);
        }
    </style>
</head>

<body class="h-full flex items-center justify-center p-4 antialiased bg-institucional-gradient relative">

    <!-- Barra superior verde institucional -->
    <div class="fixed top-0 left-0 right-0 h-10 z-50 overflow-hidden shadow-lg">
        <div class="absolute inset-0 bg-[#0F4C3A]"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-[#1E7A52] to-transparent opacity-60 animate-shimmer"
            style="width: 200%; transform: translateX(0%);">
        </div>
    </div>

    <!-- Fondo con imagen -->
    <div class="fixed inset-0 z-0">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            style="background-image: url('/images/fondologin.jpg');">
        </div>
        <div class="absolute inset-0 bg-black/70"></div>
    </div>

    <!-- Formulario con fondo BLANCO -->
    <div x-data="loginForm()"
        class="relative z-10 w-full max-w-md bg-white rounded-2xl p-8 shadow-[0_20px_70px_-15px_rgba(0,0,0,0.5)] overflow-hidden mt-14">
        <!-- Acento decorativo superior con colores del logo -->
        <div class="absolute top-0 left-0 right-0 h-1 flex">
            <div class="flex-1 bg-[#27A9E0]"></div>
            <div class="flex-1 bg-[#8B7DBB]"></div>
            <div class="flex-1 bg-[#8CC63F]"></div>
            <div class="flex-1 bg-[#FDBD10]"></div>
            <div class="flex-1 bg-[#F7941D]"></div>
            <div class="flex-1 bg-[#F15A24]"></div>
        </div>

        <!-- Encabezado con Logo -->
        <div class="text-center mb-8">
            <div class="flex justify-center mb-4">
                <img src="/images/logo-login.png" alt="Consejo de la Magistratura"
                    class="w-full max-w-[350px] h-auto object-contain">
            </div>

            <!-- Título -->
            <!-- <h1 class="text-2xl font-bold tracking-tight text-[#202625] uppercase leading-tight">
                Consejo de la<br>
                <span class="text-[#0F4C3A]">Magistratura</span>
            </h1> -->
            <div class="flex items-center justify-center gap-2 mt-2">
                <div class="h-px w-8 bg-gradient-to-r from-transparent to-[#1E7A52]"></div>
                <p class="text-xs font-medium text-[#1E7A52] tracking-wider uppercase">
                    Sistema de Control y Fiscalización
                </p>
                <div class="h-px w-8 bg-gradient-to-l from-transparent to-[#1E7A52]"></div>
            </div>

        </div>

        <!-- Alerta de Error -->
        <div x-show="errorMessage" x-transition
            class="mb-6 p-3.5 rounded-lg bg-[#F15A24]/10 border border-[#F15A24]/20 text-[#F15A24] text-xs flex items-center gap-2.5"
            style="display: none;">
            <i class="fa-solid fa-circle-exclamation text-sm shrink-0"></i>
            <span x-text="errorMessage"></span>
        </div>

        <!-- Alerta de Éxito -->
        <div x-show="successMessage" x-transition
            class="mb-6 p-3.5 rounded-lg bg-[#8CC63F]/10 border border-[#8CC63F]/20 text-[#8CC63F] text-xs flex items-center gap-2.5"
            style="display: none;">
            <i class="fa-solid fa-circle-check text-sm shrink-0"></i>
            <span x-text="successMessage"></span>
        </div>

        <!-- Formulario -->
        <form @submit.prevent="submitLogin" class="space-y-5">
            <!-- Usuario -->
            <div>
                <label class="block text-xs font-semibold text-[#66706B] uppercase tracking-wider mb-2">
                    <i class="fa-regular fa-user mr-1.5 text-[#1E7A52]"></i>
                    Usuario
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#66706B]">
                        <i class="fa-regular fa-user text-xs"></i>
                    </span>
                    <input type="text" x-model="form.username" required placeholder="Ej. admin o operador_tec"
                        class="w-full bg-[#F4F1E6] border border-[#E6EAE7] rounded-lg pl-10 pr-3.5 py-2.5 text-xs text-[#202625] placeholder-[#66706B] focus:outline-none focus:border-[#1E7A52] focus:ring-2 focus:ring-[#1E7A52]/30 transition duration-150">
                </div>
            </div>

            <!-- Contraseña -->
            <div>
                <label class="block text-xs font-semibold text-[#66706B] uppercase tracking-wider mb-2">
                    <i class="fa-regular fa-lock mr-1.5 text-[#1E7A52]"></i>
                    Contraseña
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#66706B]">
                        <i class="fa-regular fa-lock text-xs"></i>
                    </span>
                    <input :type="showPassword ? 'text' : 'password'" x-model="form.password" required
                        placeholder="••••••••••••"
                        class="w-full bg-[#F4F1E6] border border-[#E6EAE7] rounded-lg pl-10 pr-10 py-2.5 text-xs text-[#202625] placeholder-[#66706B] focus:outline-none focus:border-[#1E7A52] focus:ring-2 focus:ring-[#1E7A52]/30 transition duration-150">
                    <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#66706B] hover:text-[#202625] transition">
                        <i class="fa-regular" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>

            <!-- Botón de Envío -->
            <button type="submit" :disabled="loading"
                class="w-full mt-2 bg-[#0F4C3A] hover:bg-[#1E7A52] disabled:opacity-50 text-white font-bold py-3 rounded-lg text-xs uppercase tracking-wider transition-all duration-300 shadow-lg shadow-[#0F4C3A]/30 flex items-center justify-center gap-2 group">
                <i x-show="loading" class="fa-solid fa-circle-notch fa-spin text-sm" style="display: none;"></i>
                <span x-text="loading ? 'Validando...' : 'Iniciar Sesión'"></span>
                <i x-show="!loading"
                    class="fa-solid fa-arrow-right text-xs group-hover:translate-x-1 transition-transform duration-300"></i>
            </button>

            <div class="text-center mt-4">
                <p class="text-[10px] text-[#66706B] tracking-wider">
                    Si olvidó su contraseña, contacte al administrador del sistema.
                </p>
            </div>
        </form>

        <!-- Pie de página -->
        <div class="mt-8 pt-4 border-t border-[#E6EAE7] text-center">
            <p class="text-[11px] text-[#66706B] font-light tracking-wider">
                Consejo de la Magistratura &copy; 2026
            </p>
        </div>
    </div>

    <!-- Script -->
    <script>
        function loginForm() {
            return {
                form: {
                    username: '',
                    password: ''
                },
                showPassword: false,
                loading: false,
                errorMessage: '',
                successMessage: '',

                async submitLogin() {
                    this.loading = true;
                    this.errorMessage = '';
                    this.successMessage = '';

                    try {
                        const csrfHandle = await fetch('/sanctum/csrf-cookie', {
                            method: 'GET',
                            credentials: 'same-origin'
                        });

                        if (!csrfHandle.ok) {
                            throw new Error('No se pudo iniciar una sesión segura. Intente nuevamente.');
                        }

                        const xsrfToken = document.cookie
                            .split('; ')
                            .find(row => row.startsWith('XSRF-TOKEN='))
                            ?.split('=')[1];

                        const response = await fetch('/api/login', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-XSRF-TOKEN': decodeURIComponent(xsrfToken || '')
                            },
                            body: JSON.stringify(this.form)
                        });

                        let data = {};
                        try {
                            data = await response.json();
                        } catch (e) {
                            data = {};
                        }

                        if (!response.ok) {
                            if (response.status === 429) {
                                const segundos = Number(response.headers.get('Retry-After'));
                                if (!Number.isNaN(segundos) && segundos > 0) {
                                    throw new Error(`Demasiados intentos. Intente nuevamente en ${segundos} segundos.`);
                                }
                                throw new Error('Demasiados intentos. Espere un momento e intente nuevamente.');
                            }
                            if (response.status === 422 && data?.errors) {
                                const mensajes = Object.values(data.errors).flat().filter(Boolean).join(' ');
                                throw new Error(mensajes || data.message || 'Revise los datos ingresados.');
                            }
                            throw new Error(data.message || 'No se pudo iniciar sesión. Verifique sus datos.');
                        }

                        // Autenticación stateful: la sesión la maneja la cookie HttpOnly.
                        // No se almacena el token en localStorage (mitiga riesgo XSS).
                        this.successMessage = `¡Bienvenido(a), ${data.usuario.nombre}! (Rol: ${data.usuario.rol})`;

                        //* CODIGO ORIGINAL
                        // const destino = data.usuario.rol === 'ENCARGADA' ? '/bandeja/sorteo' : '/expedientes'; 
                        let destino = '/expedientes';

                        switch (data.usuario.rol) {
                            case 'ADMIN':
                                destino = '/administrador/dashboard';
                                break;

                            case 'ENCARGADA':
                                destino = '/encargada/dashboard';
                                break;

                            case 'TECNICO':
                                destino = '/expedientes';
                                break;

                            case 'VENTANILLA':
                                destino = '/ventanilla/aperturas';
                                break;

                            case 'AUD_JURIDICO':
                            case 'AUD_FINANCIERO':
                                destino = '/expedientes';
                                break;
                        }

                        // Unidad externa (FUNCIONARIO_*, Ventanilla de
                        // Representación Distrital): su casa es la bandeja
                        // de la unidad. Control y Fiscalización conserva su
                        // destino por rol.
                        if (data.usuario.unidad && data.usuario.unidad !== 'CONTROL_Y_FISCALIZACION') {
                            destino = '/unidad/bandeja';
                        }

                        setTimeout(() => {
                            window.location.href = destino;
                        }, 800);

                    } catch (error) {
                        this.errorMessage = error.message;
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>
</body>

</html>