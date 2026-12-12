<div class="flip-card__back">
                    <div class="title">
                        <h2>Registrarse</h2>
                    </div>
                    <div id="registroAlerta" class="alert d-none" role="alert"></div>
                    <form class="registro-form" action="#" method="POST" id="formularioRegistro">
                        @csrf
                        <div class="input-field">
                            <label for="nombre_registro">Nombre completo:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-circle-user"></i>
                                <input id="nombre_registro" type="text" name="nombre" placeholder="John Doe" required>
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="direccion_registro">Dirección:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-location-dot"></i>
                                <input id="direccion_registro" type="text" name="direccion" placeholder="Calle 123 # 45-67" required>
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="cedula_registro">Cédula:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-id-card-clip"></i>
                                <input id="cedula_registro" type="number" name="cedula" placeholder="100000000" required min="0" max="9999999999">
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="celular_registro">Celular:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-phone"></i>
                                <input id="celular_registro" type="number" name="celular" placeholder="000 000 0000" required min="0" max="9999999999">
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="profesion_registro">Profesión:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-briefcase"></i>
                                <input id="profesion_registro" type="text" name="profesion" placeholder="Ingeniero de sistemas" required minlength="5" maxlength="200">
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="password_registro">Contraseña:</label>
                            <div class="group">
                                <svg stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" class="icon">
                                    <path d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" stroke-linejoin="round" stroke-linecap="round"></path>
                                </svg>
                                <input class="input" id="password_registro" type="password" name="contraseña" placeholder="Contraseña" required>
                                <button class="toggle-password" type="button" data-password-target="password_registro" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="rol_registro">Rol:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-user-tag"></i>
                                <select class="flip-card__input" id="rol_registro" name="rol" required>
                                    <option value=""> Selecciona un rol </option>
                                    <option value="5">Instructor</option>
                                    <option value="0">Administrador</option>
                                    <option value="4">Recepción y Coordinación</option>
                                </select>
                            </div>
                        </div>

                        <div class="input-field">
                            <label for="correo_registro">Correo:</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-envelope"></i>
                                <input id="correo_registro" type="email" name="email" placeholder="example@email.com" required>
                            </div>
                        </div>

                        <div class="checkbox-field">
                            <input type="checkbox" id="terminos_registro" name="terminos" required>
                            <label for="terminos_registro">¿Acepto los Términos y Condiciones?</label>
                        </div>

                        <button class="flip-card__btn" type="submit">Registrarse</button>
                    </form>
                </div>