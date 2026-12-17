import mysql.connector

connection = mysql.connector.connect(
  host="localhost",
  user="inmuebles20261130",
  password="CEAc2627dAM123$",
  database="inmuebles20261130"
)

cursor = connection.cursor()                        
cursor.execute("SELECT * FROM inmuebles")

inmuebles = cursor.fetchall()
print(inmuebles)

cursor.close()
connection.close()

