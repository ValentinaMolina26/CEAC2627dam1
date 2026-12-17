from flask import Flask, render_template, request, redirect
import mysql.connector

app = Flask(__name__)

#conectamos con mysql
def conectar():
    conexion = mysql.connector.connect(
        host="localhost",
        user="ordenadores20261202",
        password="CeacDam1$",
        database="ordenadores20261202"
    )
    return conexion

#primer endpoint
@app.route("/")    
def inicio():

  conexion = conectar()
  cursor = conexion.cursor(dictionary=True)
  
  #consultamos los ordenadores
  cursor.execute("SELECT * FROM ordenadores")
  ordenadores = cursor.fetchall()
                       
  cursor.close()
  conexion.close()
  
  #enviamos los datos al html
  return render_template("ordenadores.html", ordenadores=ordenadores)

#segundo endpoint
@app.route("/formulario", methods=["GET", "POST"])
def nuevo_ordenador():

    if request.method == "POST":

        conexion = conectar()
        cursor = conexion.cursor()

        cursor.execute("""
            INSERT INTO ordenadores (
                nombre, tipo, referencia, marca, modelo, categoria, descripcion,
                anio_fabricacion, fecha_alta, procesador, numero_nucleos,
                frecuencia_procesador, memoria_ram, almacenamiento,
                tipo_almacenamiento, tarjeta_grafica, memoria_grafica, sistema_operativo,
                stock, wifi, disponible, reacondicionado, imagen,
                url_fabricante, precio_compra, precio_venta, garantia
            )
            VALUES (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s
            )
        """, (
            request.form["nombre"],
            request.form["tipo"],
            request.form["referencia"],
            request.form["marca"],
            request.form["modelo"],
            request.form["categoria"],
            request.form["descripcion"],
            request.form["anio_fabricacion"],
            request.form["fecha_alta"],
            request.form["procesador"],
            request.form["numero_nucleos"],
            request.form["frecuencia_procesador"],
            request.form["memoria_ram"],
            request.form["almacenamiento"],
            request.form["tipo_almacenamiento"],
            request.form["tarjeta_grafica"],
            request.form["memoria_grafica"],
            request.form["sistema_operativo"],
            request.form["stock"],
            request.form["wifi"],
            request.form["disponible"],
            request.form["reacondicionado"],
            request.form["imagen"],
            request.form["url_fabricante"],
            request.form["precio_compra"],
            request.form["precio_venta"],
            request.form["garantia"]
        ))

        conexion.commit()
        cursor.close()
        conexion.close()

        return redirect("/")

    return render_template("formulario.html")

if __name__ == "__main__":
    app.run(debug=True) 
