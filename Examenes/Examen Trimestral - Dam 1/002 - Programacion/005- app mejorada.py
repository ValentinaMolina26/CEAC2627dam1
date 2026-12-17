from flask import Flask, render_template, request, redirect
import mysql.connector
import requests
import re

app = Flask(__name__)

# CONEXION CON MYSQL
def conectar():
    conexion = mysql.connector.connect(
        host="localhost",
        user="ordenadores20261202",
        password="CeacDam1$",
        database="ordenadores20261202"
    )
    return conexion


# PRIMER ENDPOINT: PAGINA PRINCIPAL
@app.route("/")
def inicio():

    conexion = conectar()
    cursor = conexion.cursor(dictionary=True)

    cursor.execute("SELECT * FROM ordenadores")
    ordenadores = cursor.fetchall()

    cursor.close()
    conexion.close()

    return render_template("ordenadores.html", ordenadores=ordenadores)


# SEGUNDO ENDPOINT: FORMULARIO
@app.route("/formulario", methods=["GET", "POST"])
def nuevo_ordenador():

    if request.method == "POST":

        conexion = conectar()
        cursor = conexion.cursor()

        # Recogemos los datos del formulario
        datos = []

        campos = [
            "nombre",
            "tipo",
            "referencia",
            "marca",
            "modelo",
            "categoria",
            "descripcion",
            "anio_fabricacion",
            "fecha_alta",
            "procesador",
            "numero_nucleos",
            "frecuencia_procesador",
            "memoria_ram",
            "almacenamiento",
            "tipo_almacenamiento",
            "tarjeta_grafica",
            "memoria_grafica",
            "sistema_operativo",
            "stock",
            "wifi",
            "disponible",
            "reacondicionado",
            "imagen",
            "url_fabricante",
            "precio_compra",
            "precio_venta",
            "garantia"
        ]

        for campo in campos:
            valor = request.form.get(campo, "").strip()

            if valor == "":
                valor = None

            datos.append(valor)

        cursor.execute("""
            INSERT INTO ordenadores (
                nombre, tipo, referencia, marca, modelo, categoria, descripcion,
                anio_fabricacion, fecha_alta, procesador, numero_nucleos,
                frecuencia_procesador, memoria_ram, almacenamiento,
                tipo_almacenamiento, tarjeta_grafica, memoria_grafica,
                sistema_operativo, stock, wifi, disponible, reacondicionado,
                imagen, url_fabricante, precio_compra, precio_venta, garantia
            )
            VALUES (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s, %s
            )
        """, tuple(datos))

        conexion.commit()

        cursor.close()
        conexion.close()

        return redirect("/")

    return render_template("formulario.html")


# TERCER ENDPOINT: CONSULTA CON IA
@app.route("/consulta", methods=["GET", "POST"])
def consulta_ia():

    if request.method == "POST":

        peticion = request.form["peticion"].strip()

        prompt = f"""
        Convierte la petición del usuario en una consulta SQL SELECT.

        La tabla se llama ordenadores.

        Sus columnas son:
        nombre, tipo, referencia, marca, modelo,
        categoria, descripcion, anio_fabricacion, fecha_alta,
        procesador, numero_nucleos, frecuencia_procesador,
        memoria_ram, almacenamiento, tipo_almacenamiento,
        tarjeta_grafica, memoria_grafica, sistema_operativo,
        stock, wifi, disponible, reacondicionado, imagen,
        url_fabricante, precio_compra, precio_venta, garantia

        Reglas:
        - Utiliza solamente la tabla ordenadores.
        - Utiliza solamente las columnas indicadas.
        - Para buscar por modelo utiliza modelo.
        - Para buscar por categoría utiliza categoria.
        - Para buscar por memoria RAM utiliza memoria_ram.
        - Para buscar por precio utiliza precio_venta.
        - Devuelve solamente una consulta SQL SELECT.
        - No incluyas explicaciones ni Markdown.

        Petición del usuario: {peticion}
        """

        try:

            respuesta = requests.post(
                "http://localhost:11434/api/generate",
                json={
                    "model": "qwen2.5:1.5b",
                    "prompt": prompt,
                    "stream": False
                },
                timeout=180
            )

            respuesta.raise_for_status()

            sql = respuesta.json()["response"].strip()

            # Eliminamos posibles bloques Markdown
            sql = sql.replace("```sql", "")
            sql = sql.replace("```", "")
            sql = sql.strip()

            sql = sql.rstrip(";").strip()

            print("CONSULTA SQL:")
            print(sql)

            # Comprobaciones basicas de la consulta
            consulta_limpia = sql.upper()

            if (
                not consulta_limpia.startswith("SELECT ")
                or ";" in sql
                or "--" in sql
                or "/*" in sql
                or "*/" in sql
                or not re.search(r"\bFROM\s+ordenadores\b", consulta_limpia)
                or re.search(
                    r"\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|TRUNCATE|REPLACE|INTO|GRANT|REVOKE)\b",
                    consulta_limpia
                )
            ):
                return render_template(
                    "peticion.html",
                    mensaje="La IA no ha generado una consulta válida."
                )

            conexion = conectar()
            cursor = conexion.cursor(dictionary=True)

            cursor.execute(sql)
            ordenadores = cursor.fetchall()

            cursor.close()
            conexion.close()

            return render_template(
                "peticion.html",
                ordenadores=ordenadores
            )

        except Exception as error:

            print("ERROR:", error)

            return render_template(
                "peticion.html",
                mensaje="No se ha podido realizar la consulta. Comprueba que Ollama y MySQL estén funcionando."
            )

    return render_template("peticion.html")


# EJECUTAMOS LA APLICACION
if __name__ == "__main__":
    app.run(debug=True)

