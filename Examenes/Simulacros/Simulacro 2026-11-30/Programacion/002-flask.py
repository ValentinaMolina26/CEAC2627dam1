from flask import Flask, render_template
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
  
if __name__ == "__main__":
  app.run(debug=True)

