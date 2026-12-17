from flask import Flask, render_template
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
  
if __name__ == "__main__":
  app.run(debug=True)
