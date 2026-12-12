-- # Instala (o reinstala) TODOS los procedimientos almacenados.
-- # Uso con el cliente mysql, ejecutado DESDE la carpeta sql/:  SOURCE 02_procedimientos/_todos.sql;
-- # Cada archivo hace DROP PROCEDURE IF EXISTS, asi que es seguro re-ejecutarlo.

-- # inicio_sesion
SOURCE 02_procedimientos/inicio_sesion/CONSULTAR_ROL.sql;
SOURCE 02_procedimientos/inicio_sesion/SELECCION_ROL.sql;
SOURCE 02_procedimientos/inicio_sesion/VALIDACION_USUARIOS.sql;

-- # administrador_predeterminado
SOURCE 02_procedimientos/administrador_predeterminado/AGREGAR_ADMIN.sql;
SOURCE 02_procedimientos/administrador_predeterminado/INSERTAR_ADMINISTRADOR.sql;
SOURCE 02_procedimientos/administrador_predeterminado/REVISION_USUARIOS.sql;

-- # recuperacion_contrasena
SOURCE 02_procedimientos/recuperacion_contrasena/ACTUALIZAR_CONTRASENA.sql;
SOURCE 02_procedimientos/recuperacion_contrasena/INSERTAR_TOKEN.sql;
SOURCE 02_procedimientos/recuperacion_contrasena/RECOVER_PASSWORD_SEARCH_USER.sql;
SOURCE 02_procedimientos/recuperacion_contrasena/VERIFICAR_CODIGO.sql;

-- # inventario (catalogo PRODUCTS primero; INVENTORY_* lo usan)
SOURCE 02_procedimientos/inventario/PRODUCTS_ACTUALIZAR.sql;
SOURCE 02_procedimientos/inventario/PRODUCTS_CONSULTAR.sql;
SOURCE 02_procedimientos/inventario/PRODUCTS_REGISTRAR.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_ACTUALIZAR.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_CONSULTAR.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_CONSULTAR_AMBIENTE.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_CONSULTAR_ESPE.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_CONSULTAR_PRODUCTO.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_ELIMINAR.sql;
SOURCE 02_procedimientos/inventario/INVENTORY_REGISTRAR.sql;

-- # consultas
SOURCE 02_procedimientos/consultas/CONSULTA_TABLAS_DINAMICA.sql;

-- # ambientes
SOURCE 02_procedimientos/ambientes/AMBIENTE_CONSULTAR_QR.sql;
SOURCE 02_procedimientos/ambientes/AMBIENTE_TIENE_ASIGNACION.sql;
SOURCE 02_procedimientos/ambientes/AMBIENTE_CONSULTAR_INVENTARIO.sql;

-- # asignacion_ambientes
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_REGISTRAR.sql;
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_CONSULTAR_ACTIVA.sql;
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_TERMINAR.sql;
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_LISTAR.sql;
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_LISTAR_ACEPTADAS.sql;
SOURCE 02_procedimientos/asignacion_ambientes/ASIGNACION_ACEPTAR_ENTREGA.sql;
