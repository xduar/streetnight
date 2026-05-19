import sys
import os
from rembg import remove
from PIL import Image

def procesar():
    # Comprobamos que PHP nos haya enviado las dos rutas (original y destino)
    if len(sys.argv) < 3:
        print("ERROR: Faltan argumentos de ruta")
        return

    ruta_original = sys.argv[1]
    ruta_destino = sys.argv[2]

    try:
        # Comprobamos que la imagen original realmente exista donde PHP dijo
        if not os.path.exists(ruta_original):
            print(f"ERROR: No existe el archivo {ruta_original}")
            return

        # 1. Abrimos la imagen
        with Image.open(ruta_original) as img:
            # 2. La IA hace su magia
            resultado = remove(img)
            # 3. Guardamos el resultado como PNG transparente
            resultado.save(ruta_destino, "PNG")
        
        # Le avisamos a PHP que todo salió excelente
        print("EXITO")
        
    except Exception as e:
        # Si algo explota, le mandamos el error exacto a PHP
        print(f"ERROR: {str(e)}")

if __name__ == "__main__":
    procesar()