from flask import Flask, render_template, request, redirect
import mysql.connector

app = Flask(__name__)

#conexion con mysql
def conectar():
    conexion = mysql.connector.connect(
        host="localhost",
        user="inmuebles20261130",
        password="CEAc2627dAM123$",
        database="inmuebles20261130"
    )
    return conexion

#primer endpoint
@app.route("/")    
def inicio():

  conexion = conectar()
  cursor = conexion.cursor(dictionary=True)
  
  #consultamos los inmuebles
  cursor.execute("SELECT * FROM inmuebles")
  inmuebles = cursor.fetchall()
                       
  cursor.close()
  conexion.close()
  
  #enviamos datos al html
  return render_template("inmuebles.html", inmuebles=inmuebles)
  
# segundo endpoint
@app.route("/formulario", methods=["GET", "POST"])
def nuevo_inmueble():

    if request.method == "POST":

        conexion = conectar()
        cursor = conexion.cursor()

        cursor.execute("""
            INSERT INTO inmuebles (
                titulo, tipo, referencia_catastral, categoria, descripcion,
                anio_construccion, fecha_publicacion, direccion, municipio,
                codigo_postal, certificacion_energetica, superficie_construida,
                superficie_util, numero_habitaciones, numero_banios, planta,
                gastos_comunidad, ascensor, disponible, amueblado, imagen,
                url_anuncio, precio_original, precio_venta, garaje
            )
            VALUES (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s
            )
        """, (
            request.form["titulo"],
            request.form["tipo"],
            request.form["referencia_catastral"],
            request.form["categoria"],
            request.form["descripcion"],
            request.form["anio_construccion"],
            request.form["fecha_publicacion"],
            request.form["direccion"],
            request.form["municipio"],
            request.form["codigo_postal"],
            request.form["certificacion_energetica"],
            request.form["superficie_construida"],
            request.form["superficie_util"],
            request.form["numero_habitaciones"],
            request.form["numero_banios"],
            request.form["planta"],
            request.form["gastos_comunidad"],
            request.form["ascensor"],
            request.form["disponible"],
            request.form["amueblado"],
            request.form["imagen"],
            request.form["url_anuncio"],
            request.form["precio_original"],
            request.form["precio_venta"],
            request.form["garaje"]
        ))

        conexion.commit()
        cursor.close()
        conexion.close()

        return redirect("/")

    return render_template("formulario.html")

if __name__ == "__main__":
    app.run(debug=True)  

