#!/usr/bin/env python3
"""
gen_translations.py — Regenera es.php y en.php para zeyvro_connections.

Formato CORRECTO (igual que zeyvro_n8nconnector):
    $_MODULE['<{zeyvro_connections}prestashop>SOURCE_MD5'] = 'traduccion';

donde SOURCE:
    - cadenas de plantillas .tpl -> basename sin extension (panel_dashboard, panel_health, panel_oauth)
    - cadenas $this->l() de zeyvro_connections.php -> 'zeyvro_connections'

El hueco tras '}' es SIEMPRE 'prestashop' (el tema), nunca el nombre de plantilla.

Estrategia: lee en.php actual para obtener los md5 ya correctos, transforma las claves al
nuevo formato, aplica el diccionario ES, preserva entradas admin ctrl y trait intactas.
"""

import re
import os
import sys

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TRANSLATIONS_DIR = os.path.join(BASE_DIR, 'translations')
MODULE = 'zeyvro_connections'

# -----------------------------------------------------------------------
# Diccionario EN -> ES (COMPLETO, 0 cadenas sin traducir)
# -----------------------------------------------------------------------
DICT_ES = {
    # zeyvro_connections.php
    'Zeyvro Connections':
        'Zeyvro Connections',
    'Google OAuth hub (GSC/GA4) and AI keys manager for Zeyvro modules.':
        'Hub de OAuth de Google (GSC/GA4) y gestor de claves de IA para los módulos Zeyvro.',
    'Sure? Tokens and keys will NOT be deleted.':
        '¿Seguro? Los tokens y las claves NO se borrarán.',

    # panel_dashboard.tpl
    'Your Google numbers — last 28 days':
        'Tus números de Google — últimos 28 días',
    'Configure':
        'Configurar',
    'Error loading Search Console data':
        'Error al cargar los datos de Search Console',
    'Clicks (GSC)':
        'Clics (GSC)',
    'Impressions (GSC)':
        'Impresiones (GSC)',
    'Top 5 queries (clicks)':
        'Top 5 búsquedas (clics)',
    'Query':
        'Búsqueda',
    'Clicks':
        'Clics',
    'Pos.':
        'Pos.',
    'Error loading Google Analytics GA4 data':
        'Error al cargar los datos de Google Analytics GA4',
    'Sessions (GA4)':
        'Sesiones (GA4)',
    'Active users (GA4)':
        'Usuarios activos (GA4)',

    # panel_health.tpl
    'Connection status':
        'Estado de la conexión',
    'Google APIs':
        'APIs de Google',
    'Google Search Console':
        'Google Search Console',
    'Active':
        'Activo',
    'Not connected':
        'Sin conectar',
    'Google Analytics GA4':
        'Google Analytics GA4',
    'Property':
        'Propiedad',
    'AI keys (for modules that need them)':
        'Claves de IA (para módulos que las necesiten)',
    'These keys are optional. They are used by Zeyvro paid modules that offer AI features.':
        'Estas claves son opcionales. Las usan los módulos de pago de Zeyvro con funciones de IA.',
    'Configured':
        'Configurada',
    'Not configured':
        'Sin configurar',
    'Test':
        'Probar',
    'Save AI keys':
        'Guardar claves de IA',
    'Checking...':
        'Comprobando...',
    'Key is valid':
        'La clave es válida',
    'Unknown error':
        'Error desconocido',
    'Network error':
        'Error de red',

    # panel_oauth.tpl
    'Google OAuth — Your credentials':
        'Google OAuth — Tus credenciales',
    'Step 1: Credentials from your Google Cloud project':
        'Paso 1: Credenciales de tu proyecto de Google Cloud',
    'Create a project at console.cloud.google.com, enable "Search Console API" '
    'and "Google Analytics Data API", create OAuth 2.0 credentials (Web type) '
    'and add the following callback URI:':
        'Crea un proyecto en console.cloud.google.com, activa «Search Console API» '
        'y «Google Analytics Data API», crea credenciales OAuth 2.0 (tipo Web) '
        'y añade la siguiente URL de retorno:',
    'Client ID':
        'Client ID',
    'Leave blank to keep existing':
        'Déjalo en blanco para conservar el actual',
    'Client Secret':
        'Client Secret',
    'Save credentials':
        'Guardar credenciales',
    'Step 2a: Connect Google Search Console':
        'Paso 2a: Conectar Google Search Console',
    'Connected':
        'Conectado',
    'Active property (GSC)':
        'Propiedad activa (GSC)',
    'Save GSC property':
        'Guardar propiedad GSC',
    'No verified properties found in your account.':
        'No se han encontrado propiedades verificadas en tu cuenta.',
    'Disconnect GSC':
        'Desconectar GSC',
    'Connect with Google (GSC)':
        'Conectar con Google (GSC)',
    'Save the Client ID and Client Secret first.':
        'Guarda antes el Client ID y el Client Secret.',
    'Step 2b: Connect Google Analytics GA4':
        'Paso 2b: Conectar Google Analytics GA4',
    'Active property (GA4)':
        'Propiedad activa (GA4)',
    'Save GA4 property':
        'Guardar propiedad GA4',
    'No GA4 properties found in your account.':
        'No se han encontrado propiedades de GA4 en tu cuenta.',
    'Disconnect GA4':
        'Desconectar GA4',
    'Connect with Google (GA4)':
        'Conectar con Google (GA4)',
    'URL copied to clipboard':
        'URL copiada al portapapeles',
}

# -----------------------------------------------------------------------
# Fuentes con su SOURCE (orden de salida en el archivo generado)
# -----------------------------------------------------------------------
# SOURCE -> lista de md5 en el orden canonico del archivo en.php actual
SOURCE_ORDER = [
    'zeyvro_connections',
    'panel_dashboard',
    'panel_health',
    'panel_oauth',
]

# md5s a preservar en formato heredado (NO transformar)
# adminzeyvroconnectionscontroller  -> mismo formato que PS8 usa para admin controllers
# zeyvro_connections (trait/ads)    -> formato heredado
PRESERVED_MD5_ADMIN_CTRL = {
    '10feb447799cb065b63e38fadf3ef6ec',
    'aaa266748cc42ad4e752e2b6465357fa',
    '913f6de259ee7ed29434ca3cb10d156f',
    'fc5c95e9325541f8ff78437d7083bec0',
    'c1a40dbf6937f8f6dd89319f9bf9a1b7',
    'bc3f23ce26e4fba2e0de9ea250dada2e',
    'd2b4736fdb6296f44a9d3664d94cedbe',
    '6a985a956c915341cd854ccb9e42a981',
    '1be12f64466215f3ffb2a7879ec57ee8',
    '783413d18ddb5cb2492179bf2acfd7cf',
    '15776ba9e9a11ad287a8d3baf5833a6f',
}
PRESERVED_MD5_TRAIT = {
    '212648795ee66b21e544548fc3e0c896',
    'e1a028559f9f53b63f6b88387a29d91d',
}


def esc(val):
    """Escapa comillas simples para PHP."""
    return val.replace('\\', '\\\\').replace("'", "\\'")


def parse_php(path):
    """
    Lee un archivo PHP de traducciones y devuelve lista de (key_inner, value).
    key_inner = la parte interior de $_MODULE['...'].
    """
    content = open(path, encoding='utf-8').read()
    pattern = r"""\$_MODULE\['([^']+)'\]\s*=\s*'((?:[^'\\]|\\.)*)'\s*;"""
    results = []
    for m in re.finditer(pattern, content):
        results.append((m.group(1), m.group(2).replace("\\'", "'")))
    return results


def transform_key(key_inner):
    """
    Transforma una clave del formato ANTIGUO al CORRECTO.

    Antiguo:  <{zeyvro_connections}SOURCE>MD5
    Correcto: <{zeyvro_connections}prestashop>SOURCE_MD5

    Excepciones que NO se transforman:
    - adminzeyvroconnectionscontroller (formato PS8 admin ctrl)
    - trait/ads zeyvro_connections con md5 especifico
    """
    # Regex para parsear la clave
    m = re.match(
        r'^<\{zeyvro_connections\}([^>]+)>(.+)$',
        key_inner
    )
    if not m:
        return key_inner, False  # (key, was_transformed)

    source = m.group(1)
    rest = m.group(2)

    # adminzeyvroconnectionscontroller -> preservar
    if source == 'adminzeyvroconnectionscontroller':
        return key_inner, False

    # trait/ads -> preservar si el md5 coincide
    if source == 'zeyvro_connections' and rest in PRESERVED_MD5_TRAIT:
        return key_inner, False

    # Ya en formato correcto (prestashop) -> no tocar
    if source == 'prestashop':
        return key_inner, False

    # Transformar: SOURCE pasa a ser prefijo del MD5
    new_key = f'<{{{MODULE}}}prestashop>{source}_{rest}'
    return new_key, True


def main():
    en_path = os.path.join(TRANSLATIONS_DIR, 'en.php')
    es_path = os.path.join(TRANSLATIONS_DIR, 'es.php')

    en_entries = parse_php(en_path)
    es_entries = parse_php(es_path)

    # Mapa md5 -> ES_value (del es.php actual)
    # Usamos el OLD key para extraer source+md5
    es_map = {}  # (source, md5) -> es_value
    for key_inner, val in es_entries:
        m = re.match(r'^<\{zeyvro_connections\}([^>]+)>(.+)$', key_inner)
        if m:
            es_map[(m.group(1), m.group(2))] = val

    PHP_HEADER = """\
<?php
/**
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
global $_MODULE;
$_MODULE = [];
"""

    # --- Generar en.php ---
    en_lines = [PHP_HEADER]
    current_source = None
    missing_es = []

    en_out = []  # (new_key_inner, en_val, old_source, old_md5)
    for key_inner, en_val in en_entries:
        new_key, transformed = transform_key(key_inner)
        m = re.match(r'^<\{zeyvro_connections\}([^>]+)>(.+)$', key_inner)
        old_source = m.group(1) if m else ''
        old_md5 = m.group(2) if m else ''
        en_out.append((new_key, en_val, old_source, old_md5, transformed))

    # Agrupar por source para comentarios
    def source_from_new_key(new_key):
        m = re.match(r'^<\{zeyvro_connections\}([^>]+)>(.*?)(?:_[0-9a-f]{32})?$', new_key)
        if not m:
            return ''
        if m.group(1) == 'prestashop':
            # extraer source del prefijo: panel_dashboard_MD5
            parts = m.group(2).rsplit('_', 1)
            return parts[0] if len(parts) == 2 else m.group(2)
        return m.group(1)

    # en.php
    lines_en = [PHP_HEADER]
    prev_source = None
    for (new_key, en_val, old_source, old_md5, transformed) in en_out:
        src = old_source
        if src != prev_source:
            if prev_source is not None:
                lines_en.append('')
            label = f'// source: {src}' + (' (formato PS8 admin ctrl)' if src == 'adminzeyvroconnectionscontroller' else '')
            if src == 'zeyvro_connections' and old_md5 in PRESERVED_MD5_TRAIT:
                label = '// source: zeyvro_connections (trait — anuncios, formato heredado)'
            lines_en.append(label)
            prev_source = src
        lines_en.append(f"$_MODULE['{new_key}'] = '{esc(en_val)}';")

    # es.php
    lines_es = [PHP_HEADER]
    prev_source = None
    for (new_key, en_val, old_source, old_md5, transformed) in en_out:
        src = old_source
        if src != prev_source:
            if prev_source is not None:
                lines_es.append('')
            label = f'// source: {src}' + (' (formato PS8 admin ctrl)' if src == 'adminzeyvroconnectionscontroller' else '')
            if src == 'zeyvro_connections' and old_md5 in PRESERVED_MD5_TRAIT:
                label = '// source: zeyvro_connections (trait — anuncios, formato heredado)'
            lines_es.append(label)
            prev_source = src

        # Buscar traducción ES
        es_val = es_map.get((old_source, old_md5))
        if es_val is None:
            # Intentar por texto EN en el diccionario
            es_val = DICT_ES.get(en_val)
        if es_val is None:
            missing_es.append(f'  {old_source}>{old_md5}: "{en_val}"')
            es_val = en_val  # fallback a EN

        lines_es.append(f"$_MODULE['{new_key}'] = '{esc(es_val)}';")

    # Validacion
    if missing_es:
        print('WARN - Cadenas sin traduccion ES (se usa texto EN como fallback):')
        for mm in missing_es:
            print(mm)
        sys.exit(1)
    else:
        print('OK - Todas las cadenas cubiertas por el diccionario.')

    # Escribir
    en_content = '\n'.join(lines_en) + '\n'
    es_content = '\n'.join(lines_es) + '\n'

    with open(en_path, 'w', encoding='utf-8', newline='\n') as f:
        f.write(en_content)
    with open(es_path, 'w', encoding='utf-8', newline='\n') as f:
        f.write(es_content)

    print(f'Generado: {en_path}')
    print(f'Generado: {es_path}')

    # Estadísticas
    n_transformed = sum(1 for _, _, _, _, t in en_out if t)
    n_total = len(en_out)
    print(f'Total entradas: {n_total}  |  Claves transformadas: {n_transformed}  |  Preservadas: {n_total - n_transformed}')


if __name__ == '__main__':
    main()
