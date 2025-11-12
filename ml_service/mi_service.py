"""
Sistema de Detección de Trastornos Mentales - Modelo Híbrido
Implementación completa: Random Forest + SVM
Basado en las ecuaciones del documento técnico
"""

from flask import Flask, request, jsonify
from flask_cors import CORS
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.svm import SVC
from sklearn.model_selection import cross_val_score
from sklearn.preprocessing import LabelEncoder
import pickle
import os
from datetime import datetime

app = Flask(__name__)
CORS(app)

# =============================================================================
# CONSTANTES Y CONFIGURACIÓN (Tabla 1)
# =============================================================================

WEIGHTS = {
    'PHQ9': 0.15, 'GAD7': 0.15, 'BDI_II': 0.15, 'BAI': 0.10,
    'EAT26': 0.10, 'BULIT_R': 0.10, 'GHQ28': 0.10,
    'rendimiento': 0.08, 'asistencia': 0.04, 'aislamiento': 0.03
}

RANGES = {
    'PHQ9': (0, 27), 'GAD7': (0, 21), 'BDI_II': (0, 63), 'BAI': (0, 63),
    'EAT26': (0, 78), 'BULIT_R': (28, 140), 'GHQ28': (0, 84),
    'rendimiento': (0, 20), 'asistencia': (0, 100), 'aislamiento': (1, 5)
}

THRESHOLDS = {
    'PHQ9': 10, 'GAD7': 10, 'BDI_II': 20, 'BAI': 16,
    'EAT26': 20, 'BULIT_R': 104, 'GHQ28': 24,
    'rendimiento': 11, 'asistencia': 75, 'aislamiento': 4
}

SEVERITY_THRESHOLDS = {
    'PHQ9': {'leve': 5, 'moderada': 10, 'severa': 15},
    'GAD7': {'leve': 5, 'moderada': 10, 'severa': 15},
    'BDI_II': {'leve': 10, 'moderada': 20, 'severa': 29},
    'BAI': {'leve': 8, 'moderada': 16, 'severa': 26},
    'EAT26': {'moderada': 20, 'severa': 30},
    'BULIT_R': {'moderada': 104, 'severa': 120}
}

# =============================================================================
# GENERACIÓN DE DATASET SINTÉTICO (Basado en Tabla 4)
# =============================================================================

def generar_dataset_sintetico(n_samples=100):
    """
    Genera dataset sintético basado en estadísticas de Tabla 4
    
    Distribución de clases:
    - Riesgo Bajo: 35 casos (35%)
    - Riesgo Medio: 28 casos (28%)
    - Riesgo Alto: 22 casos (22%)
    - Riesgo Crítico: 15 casos (15%)
    """
    np.random.seed(42)
    
    datos = []
    labels_riesgo = []
    labels_estado = []
    
    # Distribución según documento
    distribucion = [
        ('Bajo', 35),
        ('Medio', 28),
        ('Alto', 22),
        ('Crítico', 15)
    ]
    
    for nivel, cantidad in distribucion:
        for _ in range(cantidad):
            if nivel == 'Bajo':
                # Riesgo Bajo - valores bajos en todas las escalas
                dato = {
                    'PHQ9': float(np.clip(np.random.normal(5, 2), 0, 27)),
                    'GAD7': float(np.clip(np.random.normal(4, 2), 0, 21)),
                    'BDI_II': float(np.clip(np.random.normal(12, 4), 0, 63)),
                    'BAI': float(np.clip(np.random.normal(8, 3), 0, 63)),
                    'EAT26': float(np.clip(np.random.normal(16, 3), 0, 78)),
                    'BULIT_R': float(np.clip(np.random.normal(55, 10), 28, 140)),
                    'GHQ28': float(np.clip(np.random.normal(20, 5), 0, 84)),
                    'rendimiento': float(np.clip(np.random.normal(15, 2), 0, 20)),
                    'asistencia': float(np.clip(np.random.normal(88, 5), 0, 100)),
                    'aislamiento': float(np.clip(np.random.normal(1.8, 0.6), 1, 5))
                }
                estado = 'Estable'
                
            elif nivel == 'Medio':
                # Riesgo Medio
                dato = {
                    'PHQ9': float(np.clip(np.random.normal(10, 2), 0, 27)),
                    'GAD7': float(np.clip(np.random.normal(9, 2), 0, 21)),
                    'BDI_II': float(np.clip(np.random.normal(22, 4), 0, 63)),
                    'BAI': float(np.clip(np.random.normal(16, 3), 0, 63)),
                    'EAT26': float(np.clip(np.random.normal(21, 3), 0, 78)),
                    'BULIT_R': float(np.clip(np.random.normal(75, 12), 28, 140)),
                    'GHQ28': float(np.clip(np.random.normal(30, 6), 0, 84)),
                    'rendimiento': float(np.clip(np.random.normal(12, 2), 0, 20)),
                    'asistencia': float(np.clip(np.random.normal(78, 8), 0, 100)),
                    'aislamiento': float(np.clip(np.random.normal(2.8, 0.7), 1, 5))
                }
                estado = 'En Riesgo' if np.random.random() > 0.3 else 'Estable'
                
            elif nivel == 'Alto':
                # Riesgo Alto
                dato = {
                    'PHQ9': float(np.clip(np.random.normal(17, 3), 0, 27)),
                    'GAD7': float(np.clip(np.random.normal(14, 2), 0, 21)),
                    'BDI_II': float(np.clip(np.random.normal(35, 6), 0, 63)),
                    'BAI': float(np.clip(np.random.normal(28, 4), 0, 63)),
                    'EAT26': float(np.clip(np.random.normal(28, 4), 0, 78)),
                    'BULIT_R': float(np.clip(np.random.normal(95, 15), 28, 140)),
                    'GHQ28': float(np.clip(np.random.normal(45, 8), 0, 84)),
                    'rendimiento': float(np.clip(np.random.normal(10, 2), 0, 20)),
                    'asistencia': float(np.clip(np.random.normal(68, 8), 0, 100)),
                    'aislamiento': float(np.clip(np.random.normal(3.8, 0.6), 1, 5))
                }
                estado = 'En Riesgo'
                
            else:  # Crítico
                # Riesgo Crítico
                dato = {
                    'PHQ9': float(np.clip(np.random.normal(22, 2), 0, 27)),
                    'GAD7': float(np.clip(np.random.normal(18, 2), 0, 21)),
                    'BDI_II': float(np.clip(np.random.normal(48, 6), 0, 63)),
                    'BAI': float(np.clip(np.random.normal(38, 4), 0, 63)),
                    'EAT26': float(np.clip(np.random.normal(34, 3), 0, 78)),
                    'BULIT_R': float(np.clip(np.random.normal(115, 12), 28, 140)),
                    'GHQ28': float(np.clip(np.random.normal(58, 6), 0, 84)),
                    'rendimiento': float(np.clip(np.random.normal(8.5, 1.5), 0, 20)),
                    'asistencia': float(np.clip(np.random.normal(60, 8), 0, 100)),
                    'aislamiento': float(np.clip(np.random.normal(4.5, 0.4), 1, 5))
                }
                estado = 'En Riesgo'
            
            datos.append(dato)
            labels_riesgo.append(nivel)
            labels_estado.append(estado)
    
    return datos, labels_riesgo, labels_estado


# =============================================================================
# ECUACIÓN 3: NORMALIZACIÓN MIN-MAX SCALING
# =============================================================================

def normalizar_min_max(valor, rango):
    """
    Ecuación 3: X_norm = (X - X_min) / (X_max - X_min)
    
    Transforma valores al rango [0, 1]
    """
    min_val, max_val = rango
    if max_val == min_val:
        return 0.0
    return float(np.clip((valor - min_val) / (max_val - min_val), 0, 1))


def preprocesar_datos(datos):
    """
    Pipeline de preprocesamiento (Sección 3.3.3):
    1. Normalización Min-Max Scaling (Ecuación 3)
    2. Aplicación de pesos (Tabla 1)
    """
    vector_normalizado = []
    
    for variable in ['PHQ9', 'GAD7', 'BDI_II', 'BAI', 'EAT26', 'BULIT_R', 
                     'GHQ28', 'rendimiento', 'asistencia', 'aislamiento']:
        
        valor = float(datos.get(variable, RANGES[variable][0]))
        
        # Inversión para rendimiento y asistencia
        if variable in ['rendimiento', 'asistencia']:
            valor_norm = 1 - normalizar_min_max(valor, RANGES[variable])
        else:
            valor_norm = normalizar_min_max(valor, RANGES[variable])
        
        # Aplicar peso
        valor_ponderado = float(valor_norm * WEIGHTS[variable])
        vector_normalizado.append(valor_ponderado)
    
    return np.array(vector_normalizado, dtype=np.float64)


# =============================================================================
# ENTRENAMIENTO DE MODELOS
# =============================================================================

class ModeloHibrido:
    """
    Modelo Híbrido: Random Forest + SVM
    Implementa Ecuaciones 4 y 5 del documento
    """
    
    def __init__(self):
        # Modelo 1: Random Forest (Tabla 2)
        self.rf_model = RandomForestClassifier(
            n_estimators=100,
            max_depth=10,
            min_samples_split=5,
            min_samples_leaf=2,
            criterion='gini',
            random_state=42
        )
        
        # Modelo 2: SVM con kernel RBF (Tabla 3)
        self.svm_model = SVC(
            kernel='rbf',
            gamma=0.1,
            C=1.0,
            tol=0.001,
            probability=True,
            random_state=42
        )
        
        self.label_encoder_rf = LabelEncoder()
        self.label_encoder_svm = LabelEncoder()
        
        # PRE-CONFIGURAR las clases conocidas
        self.label_encoder_rf.fit(['Bajo', 'Medio', 'Alto', 'Crítico'])
        self.label_encoder_svm.fit(['Estable', 'En Riesgo'])
        
        self.entrenado = False
    
    def entrenar(self, X, y_riesgo, y_estado):
        """
        Entrena ambos modelos del sistema híbrido
        """
        print("\n📄 Entrenando Modelo Híbrido...")
        
        # Entrenar Random Forest
        print("   → Entrenando Random Forest (100 árboles)...")
        y_riesgo_encoded = self.label_encoder_rf.transform(y_riesgo)
        self.rf_model.fit(X, y_riesgo_encoded)
        
        cv_scores = cross_val_score(self.rf_model, X, y_riesgo_encoded, cv=5)
        print(f"   → Precisión CV: {cv_scores.mean():.3f} ± {cv_scores.std():.3f}")
        
        # Entrenar SVM
        print("   → Entrenando SVM con kernel RBF...")
        y_estado_encoded = self.label_encoder_svm.transform(y_estado)
        self.svm_model.fit(X, y_estado_encoded)
        
        self.entrenado = True
        print("✅ Modelos entrenados exitosamente\n")
    
    def predecir_riesgo(self, X):
        if not self.entrenado:
            raise ValueError("Modelo no entrenado")
        
        X = np.array(X, dtype=np.float64).reshape(1, -1)
        
        # Predicción directa
        prediccion = self.rf_model.predict(X)[0]
        clase_nombre = self.label_encoder_rf.inverse_transform([int(prediccion)])[0]
        
        # Probabilidades de cada clase
        probabilidades = self.rf_model.predict_proba(X)[0]
        confianza = float(np.max(probabilidades))
        
        # Crear diccionario de votos basado en probabilidades
        votos = {}
        clases_ordenadas = self.label_encoder_rf.inverse_transform(self.rf_model.classes_)
        
        for i, clase_nombre_loop in enumerate(clases_ordenadas):
            votos[clase_nombre_loop] = int(probabilidades[i] * 100)
        
        return clase_nombre, confianza, votos
    
    def predecir_estado(self, X):
        if not self.entrenado:
            raise ValueError("Modelo no entrenado")
        
        X = np.array(X, dtype=np.float64).reshape(1, -1)
        
        # Predicción
        prediccion = self.svm_model.predict(X)[0]
        probabilidades = self.svm_model.predict_proba(X)[0]
        
        # Decodificar el estado predicho
        estado = self.label_encoder_svm.inverse_transform([prediccion])[0]
        
        # Obtener probabilidad de "En Riesgo"
        clases_nombres = self.label_encoder_svm.inverse_transform(self.svm_model.classes_)
        
        # Buscar índice de "En Riesgo" en las clases
        try:
            idx_riesgo = list(clases_nombres).index('En Riesgo')
            prob_riesgo = float(probabilidades[idx_riesgo])
        except ValueError:
            # Si no existe "En Riesgo", usar la probabilidad de la predicción
            prob_riesgo = float(probabilidades[prediccion])
        
        return estado, prob_riesgo
    
    def guardar(self, ruta='modelo_hibrido.pkl'):
        with open(ruta, 'wb') as f:
            pickle.dump(self, f)
        print(f"💾 Modelo guardado en: {ruta}")
    
    @staticmethod
    def cargar(ruta='modelo_hibrido.pkl'):
        if os.path.exists(ruta):
            with open(ruta, 'rb') as f:
                return pickle.load(f)
        return None

# =============================================================================
# INICIALIZACIÓN Y ENTRENAMIENTO
# =============================================================================

# Variable global para el modelo
modelo_hibrido = None

def inicializar_modelo(forzar_reentrenamiento=False):
    """Inicializa o carga el modelo híbrido"""
    global modelo_hibrido
    
    ruta_modelo = 'modelo_hibrido.pkl'
    
    # Verificar si existe modelo y si debe forzarse reentrenamiento
    if forzar_reentrenamiento and os.path.exists(ruta_modelo):
        print("\n🗑️  Eliminando modelo anterior...")
        os.remove(ruta_modelo)
    
    # Intentar cargar modelo existente
    if not forzar_reentrenamiento and os.path.exists(ruta_modelo):
        try:
            modelo_hibrido = ModeloHibrido.cargar(ruta_modelo)
            if modelo_hibrido is not None:
                print("\n✅ Modelo híbrido cargado desde archivo")
                return
        except Exception as e:
            print(f"\n⚠️  Error al cargar modelo: {e}")
            print("   🔄 Eliminando modelo corrupto y reentrenando...")
            os.remove(ruta_modelo)
    
    # Entrenar nuevo modelo
    print("\n🔧 Generando dataset sintético y entrenando modelo...")
    
    # Generar datos (Tabla 4)
    datos, labels_riesgo, labels_estado = generar_dataset_sintetico(100)
    
    # Preprocesar datos
    X = np.array([preprocesar_datos(d) for d in datos])
    
    print(f"   📊 Dataset generado: {len(datos)} estudiantes")
    print(f"   🎯 Labels únicos de riesgo: {set(labels_riesgo)}")
    print(f"   🎯 Labels únicos de estado: {set(labels_estado)}")
    
    # Crear y entrenar modelo
    modelo_hibrido = ModeloHibrido()
    
    try:
        modelo_hibrido.entrenar(X, labels_riesgo, labels_estado)
        
        # Guardar modelo
        modelo_hibrido.guardar(ruta_modelo)
        
        print("✅ Modelo entrenado y guardado exitosamente\n")
    except Exception as e:
        print(f"❌ Error al entrenar modelo: {e}")
        raise


# =============================================================================
# DETECCIÓN DE TRASTORNOS ESPECÍFICOS
# =============================================================================

def detectar_trastornos_especificos(datos):
    """Detecta trastornos específicos usando umbrales clínicos"""
    trastornos = []
    
    # DEPRESIÓN
    phq9 = datos.get('PHQ9', 0)
    bdi = datos.get('BDI_II', 0)
    
    if phq9 >= SEVERITY_THRESHOLDS['PHQ9']['severa'] or bdi >= SEVERITY_THRESHOLDS['BDI_II']['severa']:
        trastornos.append({
            'nombre': 'Depresión Severa',
            'severidad': 'Severa',
            'instrumentos': {'PHQ9': phq9, 'BDI_II': bdi}
        })
    elif phq9 >= SEVERITY_THRESHOLDS['PHQ9']['moderada'] or bdi >= SEVERITY_THRESHOLDS['BDI_II']['moderada']:
        trastornos.append({
            'nombre': 'Depresión Moderada',
            'severidad': 'Moderada',
            'instrumentos': {'PHQ9': phq9, 'BDI_II': bdi}
        })
    elif phq9 >= SEVERITY_THRESHOLDS['PHQ9']['leve'] or bdi >= SEVERITY_THRESHOLDS['BDI_II']['leve']:
        trastornos.append({
            'nombre': 'Depresión Leve',
            'severidad': 'Leve',
            'instrumentos': {'PHQ9': phq9, 'BDI_II': bdi}
        })
    
    # ANSIEDAD
    gad7 = datos.get('GAD7', 0)
    bai = datos.get('BAI', 0)
    
    if gad7 >= SEVERITY_THRESHOLDS['GAD7']['severa'] or bai >= SEVERITY_THRESHOLDS['BAI']['severa']:
        trastornos.append({
            'nombre': 'Ansiedad Severa',
            'severidad': 'Severa',
            'instrumentos': {'GAD7': gad7, 'BAI': bai}
        })
    elif gad7 >= SEVERITY_THRESHOLDS['GAD7']['moderada'] or bai >= SEVERITY_THRESHOLDS['BAI']['moderada']:
        trastornos.append({
            'nombre': 'Ansiedad Moderada',
            'severidad': 'Moderada',
            'instrumentos': {'GAD7': gad7, 'BAI': bai}
        })
    elif gad7 >= SEVERITY_THRESHOLDS['GAD7']['leve'] or bai >= SEVERITY_THRESHOLDS['BAI']['leve']:
        trastornos.append({
            'nombre': 'Ansiedad Leve',
            'severidad': 'Leve',
            'instrumentos': {'GAD7': gad7, 'BAI': bai}
        })
    
    # TRASTORNOS ALIMENTARIOS
    eat26 = datos.get('EAT26', 0)
    bulit = datos.get('BULIT_R', 28)
    
    if eat26 >= SEVERITY_THRESHOLDS['EAT26']['severa'] or bulit >= SEVERITY_THRESHOLDS['BULIT_R']['severa']:
        trastornos.append({
            'nombre': 'Trastorno Alimentario Severo',
            'severidad': 'Severa',
            'instrumentos': {'EAT26': eat26, 'BULIT_R': bulit}
        })
    elif eat26 >= SEVERITY_THRESHOLDS['EAT26']['moderada'] or bulit >= SEVERITY_THRESHOLDS['BULIT_R']['moderada']:
        trastornos.append({
            'nombre': 'Riesgo de Trastorno Alimentario',
            'severidad': 'Moderada',
            'instrumentos': {'EAT26': eat26, 'BULIT_R': bulit}
        })
    
    # FACTORES CONTEXTUALES
    rendimiento = datos.get('rendimiento', 20)
    if rendimiento <= THRESHOLDS['rendimiento']:
        trastornos.append({
            'nombre': 'Bajo Rendimiento Académico',
            'severidad': 'Leve',
            'instrumentos': {'rendimiento': rendimiento}
        })
    
    asistencia = datos.get('asistencia', 100)
    if asistencia <= THRESHOLDS['asistencia']:
        trastornos.append({
            'nombre': 'Baja Asistencia',
            'severidad': 'Leve',
            'instrumentos': {'asistencia': f'{asistencia}%'}
        })
    
    aislamiento = datos.get('aislamiento', 1)
    if aislamiento >= THRESHOLDS['aislamiento']:
        severidad = 'Severa' if aislamiento >= 5 else 'Moderada'
        trastornos.append({
            'nombre': 'Aislamiento Social',
            'severidad': severidad,
            'instrumentos': {'aislamiento': aislamiento}
        })
    
    return trastornos


# =============================================================================
# ENDPOINTS DE LA API
# =============================================================================

@app.route('/health', methods=['GET'])
def health_check():
    """Verificar estado del servicio"""
    return jsonify({
        'status': 'ok',
        'message': 'Sistema de Detección - Modelo Híbrido Activo',
        'timestamp': datetime.now().isoformat(),
        'version': '3.0',
        'modelo': 'Random Forest + SVM',
        'entrenado': modelo_hibrido.entrenado if modelo_hibrido else False
    })


@app.route('/reentrenar', methods=['POST'])
def reentrenar_modelo():
    """Forzar reentrenamiento del modelo"""
    try:
        print("\n🔄 Solicitado reentrenamiento del modelo...")
        inicializar_modelo(forzar_reentrenamiento=True)
        
        if modelo_hibrido and modelo_hibrido.entrenado:
            return jsonify({
                'success': True,
                'message': 'Modelo reentrenado exitosamente',
                'timestamp': datetime.now().isoformat()
            })
        else:
            return jsonify({
                'success': False,
                'error': 'Modelo no se pudo entrenar'
            }), 500
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e),
            'tipo': type(e).__name__
        }), 500


@app.route('/analizar', methods=['POST'])
def analizar_estudiante():
    """
    Análisis completo con modelo híbrido
    """
    datos = request.json
    
    if not datos:
        return jsonify({'success': False, 'error': 'No se recibieron datos'}), 400
    
    if not modelo_hibrido or not modelo_hibrido.entrenado:
        return jsonify({'success': False, 'error': 'Modelo no inicializado'}), 500
    
    try:
        # PASO 1: Preprocesamiento
        vector_normalizado = preprocesar_datos(datos)
        puntuacion_global = float(np.sum(vector_normalizado))
        
        print(f"\n🔍 DEBUG - Vector normalizado shape: {vector_normalizado.shape}")
        print(f"🔍 DEBUG - Vector normalizado: {vector_normalizado}")
        
        # PASO 2: Clasificación con Random Forest
        print("🔍 DEBUG - Intentando predecir riesgo...")
        nivel_riesgo, confianza_rf, votos = modelo_hibrido.predecir_riesgo(vector_normalizado)
        print(f"✅ DEBUG - Riesgo predicho: {nivel_riesgo}")
        
        # PASO 3: Diagnóstico con SVM
        print("🔍 DEBUG - Intentando predecir estado...")
        estado_deteccion, prob_riesgo = modelo_hibrido.predecir_estado(vector_normalizado)
        print(f"✅ DEBUG - Estado predicho: {estado_deteccion}")
        
        # PASO 4: Detección de trastornos
        trastornos = detectar_trastornos_especificos(datos)
        
        # PASO 5: Descripción
        if estado_deteccion == 'En Riesgo':
            if nivel_riesgo == 'Crítico':
                descripcion = 'Requiere intervención inmediata por profesionales'
            elif nivel_riesgo == 'Alto':
                descripcion = 'Requiere evaluación profesional urgente'
            else:
                descripcion = 'Requiere seguimiento cercano'
        else:
            descripcion = 'Sin indicadores de riesgo significativos actualmente'
        
        resultado = {
            'success': True,
            'nivel_riesgo': nivel_riesgo,
            'confianza_rf': round(confianza_rf, 3),
            'votos_rf': votos,
            'estado_deteccion': estado_deteccion,
            'probabilidad_riesgo_svm': round(prob_riesgo, 3),
            'descripcion_estado': descripcion,
            'puntuacion_global': round(puntuacion_global, 3),
            'trastornos': trastornos,
            'total_trastornos': len(trastornos),
            'timestamp': datetime.now().isoformat(),
            'modelo': 'Híbrido (RF + SVM)',
            'ecuaciones_aplicadas': ['Ecuación 3 (Min-Max)', 'Ecuación 4 (RF)', 'Ecuación 5 (SVM)']
        }
        
        return jsonify(resultado)
    
    except Exception as e:
        import traceback
        error_completo = traceback.format_exc()
        print(f"\n❌ ERROR COMPLETO:\n{error_completo}")
        return jsonify({
            'success': False,
            'error': str(e),
            'tipo': type(e).__name__,
            'traceback': error_completo
        }), 500


@app.route('/batch-analizar', methods=['POST'])
def analizar_lote():
    """Analizar múltiples estudiantes"""
    try:
        datos_estudiantes = request.json.get('estudiantes', [])
        
        if not datos_estudiantes:
            return jsonify({'success': False, 'error': 'No hay estudiantes'}), 400
        
        resultados = []
        for datos in datos_estudiantes:
            vector = preprocesar_datos(datos)
            nivel_riesgo, confianza_rf, _ = modelo_hibrido.predecir_riesgo(vector)
            estado, prob_riesgo = modelo_hibrido.predecir_estado(vector)
            trastornos = detectar_trastornos_especificos(datos)
            
            resultados.append({
                'student_id': datos.get('student_id'),
                'nivel_riesgo': nivel_riesgo,
                'estado_deteccion': estado,
                'confianza_rf': round(confianza_rf, 3),
                'probabilidad_riesgo_svm': round(prob_riesgo, 3),
                'total_trastornos': len(trastornos)
            })
        
        return jsonify({
            'success': True,
            'resultados': resultados,
            'total_analizados': len(resultados)
        })
    
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)}), 500


# =============================================================================
# INICIAR SERVIDOR
# =============================================================================

if __name__ == '__main__':
    PORT = 5001
    
    print("=" * 70)
    print("🧠 SISTEMA DE DETECCIÓN DE TRASTORNOS MENTALES")
    print("   Modelo Híbrido: Random Forest + SVM")
    print("=" * 70)
    
    # Inicializar modelo
    inicializar_modelo()
    
    print(f"\n✅ Servicio iniciado en: http://localhost:{PORT}")
    print("\n📊 Características:")
    print("   • Ecuación 1: Índice de Gini (Random Forest)")
    print("   • Ecuación 2: Kernel RBF (SVM)")
    print("   • Ecuación 3: Min-Max Scaling")
    print("   • Ecuación 4: Votación RF (100 árboles)")
    print("   • Ecuación 5: Función de decisión SVM")
    print("\n📈 Modelos:")
    print("   • Random Forest: 100 árboles, max_depth=10")
    print("   • SVM: kernel RBF, γ=0.1, C=1.0")
    print("\n📡 Endpoints:")
    print("   - GET  /health           (verificar estado)")
    print("   - POST /analizar         (analizar estudiante)")
    print("   - POST /batch-analizar   (analizar múltiples)")
    print("   - POST /reentrenar       (forzar reentrenamiento)")
    print("\n⏸️  Presiona CTRL+C para detener")
    print("\n💡 TIP: Si hay errores de predicción, visita:")
    print(f"   http://localhost:{PORT}/reentrenar (método POST)")
    print()
    
    try:
        app.run(host='127.0.0.1', port=PORT, debug=True, use_reloader=False)
    except OSError as e:
        print(f"\n❌ ERROR: Puerto {PORT} ocupado")
        print(f"   {e}")