from flask import Flask, request, jsonify
from sklearn.neural_network import MLPClassifier
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.pipeline import make_pipeline
from sklearn.model_selection import StratifiedKFold, cross_val_score
from PIL import Image, ImageStat
import numpy as np
import unicodedata
import re
import os

app = Flask(__name__)

# Limpiar acentos y recortar terminaciones para entender frases nuevas
def limpiar_texto(texto):
    texto = texto.lower().strip()
    texto = ''.join(c for c in unicodedata.normalize('NFD', texto) if unicodedata.category(c) != 'Mn')
    palabras = re.findall(r'[a-zñ]+', texto)
    raices = []
    for p in palabras:
        if len(p) > 5:
            p = re.sub(r'(aciones|acion|amientos|amiento|idades|idad|icos|icas|ico|ica|es|s)$', '', p)
        raices.append(p)
    return " ".join(raices)


# 1. REDES NEURONALES PARA TEXTO (Medallas y Devoluciones)

# 15 ejemplos base (5 Bronce, 5 Plata, 5 Oro)
frases_medallas = [
    "asistencia a platica informativa",
    "reunion general de academia",
    "llenar encuesta de seguimiento",
    "entrega de planeacion basica",
    "apoyo logistico en evento",
    "curso de induccion docente",
    "taller de actualizacion pedagogica",
    "seminario de tutorias academicas",
    "capacitacion en herramientas digitales",
    "participacion en comite academico",
    "diseño de especialidad e instrumentaciones didacticas",
    "proyecto de investigacion aplicada",
    "ayudar a jefes de carrera en acreditacion",
    "publicacion de articulo cientifico o libro",
    "desarrollo de programa de estudios nuevo"
]
etiquetas_medallas = ["Bronce"]*5 + ["Plata"]*5 + ["Oro"]*5

# Peso por nivel de medalla para resolver mezclas de frases
pesos_nivel = {"Bronce": 1.0, "Plata": 1.25, "Oro": 1.5}

frases_limpias = [limpiar_texto(f) for f in frases_medallas]

vec_palabras = TfidfVectorizer(ngram_range=(1, 2))
vec_letras = TfidfVectorizer(analyzer="char_wb", ngram_range=(3, 5))

X_pal = vec_palabras.fit_transform(frases_limpias)
X_let = vec_letras.fit_transform(frases_limpias)

red_medalla = MLPClassifier(
    hidden_layer_sizes=(16, 8),
    activation="relu",
    max_iter=1500,
    random_state=42
).fit(X_pal, etiquetas_medallas)

# Calcula qué medalla merece cualquier frase nueva o mezclada
def calcular_medalla(texto):
    texto_limpio = limpiar_texto(texto)
    if not texto_limpio:
        return {"medalla_sugerida": "Bronce", "confianza_ia": 0.0}

    v_pal = vec_palabras.transform([texto_limpio])
    v_let = vec_letras.transform([texto_limpio])
    clases = list(red_medalla.classes_)

    # Probabilidad de la red neuronal + parecido contra los 15 ejemplos
    probs_red = red_medalla.predict_proba(v_pal)[0]
    sim_pal = cosine_similarity(v_pal, X_pal)[0]
    sim_let = cosine_similarity(v_let, X_let)[0]
    sim_total = (0.65 * sim_pal) + (0.35 * sim_let)

    suma_ejemplos = np.zeros(len(clases))
    for i, med in enumerate(etiquetas_medallas):
        suma_ejemplos[clases.index(med)] += sim_total[i]

    multiplicador = np.array([pesos_nivel[c] for c in clases])
    if suma_ejemplos.sum() > 0:
        dist = suma_ejemplos / suma_ejemplos.sum()
        puntaje = ((0.45 * probs_red) + (0.55 * dist)) * multiplicador
    else:
        puntaje = probs_red * multiplicador

    probs_final = puntaje / puntaje.sum()
    ganadora = int(np.argmax(probs_final))
    mas_parecida = int(np.argmax(sim_total))

    return {
        "medalla_sugerida": clases[ganadora],
        "confianza_ia": round(float(probs_final[ganadora]) * 100, 2),
        "ejemplo_parecido": frases_medallas[mas_parecida],
        "pesos": {clases[i]: round(float(probs_final[i]) * 100, 2) for i in range(len(clases))}
    }


# Red neuronal para motivos de devolución
frases_dev = [
    "archivo borroso ilegible", "imagen oscura o cortada", "no se alcanza a leer nada",
    "documento incompleto falta firma", "no tiene sello oficial", "constancia sin firma del jefe",
    "no corresponde a la actividad", "comprobante de otro evento", "archivo equivocado de actividad",
    "fecha fuera de periodo", "constancia vencida semestre pasado", "fecha incorrecta del documento"
]
etiquetas_dev = (
    ["Archivo Ilegible"]*3 +
    ["Constancia Incompleta"]*3 +
    ["Actividad No Corresponde"]*3 +
    ["Fecha Incorrecta"]*3
)

recomendaciones = {
    "Archivo Ilegible": "Sube una imagen o PDF nítido y bien iluminado.",
    "Constancia Incompleta": "Verifica que incluya nombre, firma y sello oficial.",
    "Actividad No Corresponde": "Adjunta el comprobante exacto de esta actividad.",
    "Fecha Incorrecta": "Asegúrate de que la fecha corresponda al semestre vigente."
}

modelo_dev = make_pipeline(
    TfidfVectorizer(),
    MLPClassifier(hidden_layer_sizes=(12, 6), activation="relu", max_iter=1000, random_state=42)
).fit(frases_dev, etiquetas_dev)


# 2. RED NEURONAL PARA DOCUMENTOS (Peso, brillo y contraste)
# 0 = Formato Dudoso, 1 = Pre-aprobado IA
datos_docs = [
    [0.05, 0.12, 0.08], [0.08, 0.95, 0.05], [0.10, 0.18, 0.10], [0.06, 0.90, 0.07],
    [0.12, 0.22, 0.09], [0.07, 0.88, 0.06],
    [0.65, 0.76, 0.68], [0.82, 0.71, 0.74], [0.58, 0.66, 0.62], [0.90, 0.79, 0.84],
    [0.72, 0.74, 0.70], [0.85, 0.80, 0.78]
]
clases_docs = [0, 0, 0, 0, 0, 0, 1, 1, 1, 1, 1, 1]

red_documentos = MLPClassifier(
    hidden_layer_sizes=(8, 4),
    activation="relu",
    max_iter=1000,
    random_state=42
).fit(datos_docs, clases_docs)


# 3. VALIDACIÓN CRUZADA (3 pliegues)
cv = StratifiedKFold(n_splits=3, shuffle=True, random_state=42)

acc_med = cross_val_score(make_pipeline(TfidfVectorizer(ngram_range=(1, 2)), MLPClassifier(hidden_layer_sizes=(16, 8), max_iter=1500, random_state=42)), frases_limpias, etiquetas_medallas, cv=cv)
acc_dev = cross_val_score(make_pipeline(TfidfVectorizer(), MLPClassifier(hidden_layer_sizes=(12, 6), max_iter=1000, random_state=42)), frases_dev, etiquetas_dev, cv=cv)
acc_doc = cross_val_score(MLPClassifier(hidden_layer_sizes=(8, 4), max_iter=1000, random_state=42), datos_docs, clases_docs, cv=cv)

print("--- Validacion Cruzada ---")
print(f"Medallas:     {round(float(acc_med.mean()) * 100, 2)}%")
print(f"Devoluciones: {round(float(acc_dev.mean()) * 100, 2)}%")
print(f"Documentos:   {round(float(acc_doc.mean()) * 100, 2)}%")


# 4. RUTAS PARA PHP

@app.route('/validacion_cruzada', methods=['GET'])
def validacion_cruzada():
    return jsonify({
        "modelo": "MLPClassifier (Redes Neuronales)",
        "medallas": round(float(acc_med.mean()) * 100, 2),
        "devoluciones": round(float(acc_dev.mean()) * 100, 2),
        "documentos": round(float(acc_doc.mean()) * 100, 2)
    })

@app.route('/validar_evidencia', methods=['POST'])
def validar_evidencia():
    datos = request.get_json(silent=True) or {}
    ruta = datos.get('ruta', '')
    frase_docente = datos.get('texto_docente', '').strip()

    if not os.path.exists(ruta):
        return jsonify({"validacion_ia": "Formato Dudoso", "confianza_ia": 15.0})

    kb = os.path.getsize(ruta) / 1024.0

    if ruta.lower().endswith(('.png', '.jpg', '.jpeg')):
        img = Image.open(ruta).convert('L').resize((64, 64))
        stats = ImageStat.Stat(img)
        brillo = stats.mean[0] / 255.0
        contraste = min(1.0, (stats.stddev[0] / 255.0) * 2.5)
        entrada = [min(1.0, kb / 150.0), brillo, contraste]
    elif ruta.lower().endswith('.pdf'):
        entrada = [min(1.0, kb / 150.0), 0.72 if kb > 5 else 0.15, 0.70 if kb > 5 else 0.10]
    else:
        return jsonify({"validacion_ia": "Formato Dudoso", "confianza_ia": 20.0})

    probs = red_documentos.predict_proba([entrada])[0]
    clase = int(red_documentos.predict([entrada])[0])

    res = {
        "validacion_ia": "Pre-aprobado IA" if clase == 1 else "Formato Dudoso",
        "confianza_ia": round(float(probs[clase]) * 100, 2)
    }

    if frase_docente:
        res["analisis_frase"] = calcular_medalla(frase_docente)

    return jsonify(res)

@app.route('/sugerir_actividad', methods=['POST'])
def sugerir_actividad():
    datos = request.get_json(silent=True) or {}
    texto = f"{datos.get('titulo', '')} {datos.get('descripcion', '')}".strip()
    return jsonify(calcular_medalla(texto))

@app.route('/clasificar_devolucion', methods=['POST'])
def clasificar_devolucion():
    datos = request.get_json(silent=True) or {}
    comentario = datos.get('comentario', '').strip()

    if not comentario:
        return jsonify({"categoria": "Sin especificar", "recomendacion": "Revisa los requisitos y vuelve a subir."})

    probs = modelo_dev.predict_proba([comentario])[0]
    clase = int(probs.argmax())
    cat = modelo_dev.classes_[clase]

    return jsonify({
        "categoria": cat,
        "recomendacion": recomendaciones[cat],
        "confianza_ia": round(float(probs[clase]) * 100, 2)
    })

@app.route('/generar_felicitacion', methods=['POST'])
def generar_felicitacion():
    datos = request.get_json(silent=True) or {}
    actividad = datos.get('actividad', 'la actividad').strip()
    return jsonify({
        "categoria": "Evidencia Aprobada",
        "recomendacion": f"¡Excelente trabajo! Tu evidencia para '{actividad}' cumple con todos los requisitos académicos."
    })

if __name__ == '__main__':
    app.run(port=5000)