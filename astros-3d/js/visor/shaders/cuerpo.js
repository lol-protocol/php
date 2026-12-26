/*
 * Shaders (GLSL ES 3.00) del cuerpo del astro y de su capa de nubes. Son cadenas de texto: no tocan WebGL.
 * Se cargan como AstrosVisor.shadersCuerpo.
 */
(function (raiz) {
  'use strict';

  // La luz de una cara según d, el coseno con la dirección de la luz: nunca del todo negra. La comparten cuerpo y nubes.
  const ILUMINACION = '(0.06 + 0.94 * d)';

  const VS_CUERPO = `#version 300 es
layout(location=0) in vec3 aPos;
layout(location=1) in vec2 aUv;
uniform mat4 uMVP;
uniform mat4 uModelo;
out vec2 vUv;
out vec3 vNor;
out vec3 vPos;
out vec3 vObj;
void main() {
  vUv = aUv;
  vObj = aPos;
  vNor = mat3(uModelo) * aPos;
  vPos = (uModelo * vec4(aPos, 1.0)).xyz;
  gl_Position = uMVP * vec4(aPos, 1.0);
}`;

  // Cuerpo: color de la textura, iluminado por la luz, con relieve (normal inclinada con el mapa de normales,
  // calculado en la CPU) y con la sombra de sus anillos si los tiene.
  const FS_CUERPO = `#version 300 es
precision highp float;
in vec2 vUv;
in vec3 vNor;
in vec3 vPos;
in vec3 vObj;
uniform sampler2D uTex;
uniform sampler2D uAnillo;
uniform sampler2D uRelieve;
uniform mat4 uModelo;
uniform vec3 uLuz;
uniform float uEmision;
uniform float uRelieveActivo;
uniform float uAnilloActivo;
uniform vec3 uEjeAnillo;
uniform float uAnilloInterior;
uniform float uAnilloExterior;
out vec4 salida;

// Normal del relieve: el mapa guarda la inclinación en el plano tangente (x al este, y al norte, z hacia
// fuera). El este y el norte salen de la posición, porque el eje de giro es Y y la textura es equirectangular.
vec3 normalConRelieve(vec3 pObj, vec2 uv) {
  vec3 nt = texture(uRelieve, uv).xyz * 2.0 - 1.0;
  vec3 p = normalize(pObj);
  vec3 este = cross(p, vec3(0.0, 1.0, 0.0));
  if (length(este) < 0.0001) este = vec3(1.0, 0.0, 0.0);
  este = normalize(este);
  vec3 norte = cross(este, p);
  vec3 nObj = normalize(este * nt.x + norte * nt.y + p * nt.z);
  return normalize(mat3(uModelo) * nObj);
}

// Sombra de los anillos sobre el planeta: el rayo hacia la luz cruza el plano de los anillos a una
// distancia r del centro; si cae entre sus radios, se oscurece según la opacidad del anillo ahí.
// Es la misma cuenta que js/nucleo/sombras.js (cruceConElPlanoDeAnillos), que es la versión probada.
float sombraAnillos(vec3 p, vec3 l) {
  if (uAnilloActivo < 0.5) return 1.0;
  float lateral = dot(uEjeAnillo, l);
  if (abs(lateral) < 0.000001) return 1.0;
  float t = -dot(uEjeAnillo, p) / lateral;
  if (t <= 0.0) return 1.0;
  float r = length(p + t * l);
  if (r < uAnilloInterior || r > uAnilloExterior) return 1.0;
  float a = textureLod(uAnillo, vec2((r - uAnilloInterior) / (uAnilloExterior - uAnilloInterior), 0.5), 0.0).a;
  return 1.0 - 0.9 * a;
}

void main() {
  vec3 albedo = texture(uTex, vUv).rgb;
  vec3 ng = normalize(vNor);
  vec3 n = ng;
  vec3 l = normalize(uLuz);
  if (uRelieveActivo > 0.5) {
    n = normalConRelieve(vObj, vUv);
  }
  float d = max(dot(n, l), 0.0);
  // Con relieve, la normal inclinada podría iluminar un punto que la superficie da de espaldas a la luz.
  if (uRelieveActivo > 0.5) d *= smoothstep(0.0, 0.08, dot(ng, l));
  d *= sombraAnillos(normalize(vPos), l);
  vec3 iluminado = albedo * ${ILUMINACION};
  vec3 emitido = albedo * 0.92;
  salida = vec4(mix(iluminado, emitido, uEmision), 1.0);
}`;

  // Capa de nubes (RGBA): se ilumina igual que el cuerpo y su opacidad sale del canal alfa de la textura.
  const FS_NUBES = `#version 300 es
precision highp float;
in vec2 vUv;
in vec3 vNor;
uniform sampler2D uTex;
uniform vec3 uLuz;
out vec4 salida;
void main() {
  vec4 t = texture(uTex, vUv);
  float d = max(dot(normalize(vNor), normalize(uLuz)), 0.0);
  salida = vec4(t.rgb * ${ILUMINACION}, t.a);
}`;

  const API = { VS_CUERPO: VS_CUERPO, FS_CUERPO: FS_CUERPO, FS_NUBES: FS_NUBES };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).shadersCuerpo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
