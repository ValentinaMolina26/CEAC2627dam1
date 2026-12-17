import mysql.connector

connection = mysql.connector.connect(
  host="localhost",
  user="ordenadores20261202",
  password="CeacDam1$",
  database="ordenadores20261202"
)

cursor = connection.cursor()                        
cursor.execute("SELECT * FROM ordenadores")

ordenadores = cursor.fetchall()
print(ordenadores)

cursor.close()
connection.close()

