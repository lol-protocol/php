/*
 * Shaders (GLSL ES 3.00) del halo (o corona) y de los anillos. Son cadenas de texto: no tocan WebGL.
 * Se cargan como AstrosVisor.shadersHaloYAnillo.
 */
(function (raiz) {
  'use strict';

  const VS_HALO = `#version 300 es
layout(location=0) in vec3 aPos;
layout(location=1) in vec2 aUv;
uniform mat4 uMVP;
uniform mat3 uRotVista;
out float vFrente;
void main() {
  vFrente = (uRotVista * aPos).z;
  gl_Position = uMVP * vec4(aPos, 1.0);
}`;

  // Halo de Fresnel: brilla en el borde, donde la superficie se ve de canto.
  const FS_HALO = `#version 300 es
precision highp float;
in float vFrente;
uniform vec3 uColor;
uniform float uPot;
uniform float uIntensidad;
out vec4 salida;
void main() {
  float z = clamp(vFrente, 0.0, 1.0);
  // Se apaga en el borde exterior: sin esa caída, el halo termina en un anillo duro.
  float f = pow(1.0 - z, uPot) * smoothstep(0.0, 0.3, z);
  salida = vec4(uColor * f * uIntensidad, 1.0);
}`;

  const VS_ANILLO = `#version 300 es
layout(location=0) in vec3 aPos;
layout(location=1) in vec2 aUv;
uniform mat4 uMVP;
uniform mat4 uModelo;
out vec2 vUv;
out vec3 vPos;
void main() {
  vUv = aUv;
  vPos = (uModelo * vec4(aPos, 1.0)).xyz;
  gl_Position = uMVP * vec4(aPos, 1.0);
}`;

  // Anillo: su textura con su opacidad, y la sombra que el planeta le echa si queda entre el anillo y la luz
  // (misma cuenta que enSombraDelPlaneta en js/nucleo/sombras.js, con un borde suave para la penumbra).
  const FS_ANILLO = `#version 300 es
precision highp float;
in vec2 vUv;
in vec3 vPos;
uniform sampler2D uAnillo;
uniform float uBrillo;
uniform vec3 uLuz;
out vec4 salida;
void main() {
  vec4 t = texture(uAnillo, vec2(vUv.x, 0.5));
  vec3 l = normalize(uLuz);
  float tc = -dot(vPos, l);
  float sombra = 1.0;
  if (tc > 0.0) {
    float dist = length(vPos + tc * l);
    sombra = mix(0.15, 1.0, smoothstep(0.96, 1.04, dist));
  }
  salida = vec4(t.rgb * uBrillo * sombra, t.a);
}`;

  const API = { VS_HALO: VS_HALO, FS_HALO: FS_HALO, VS_ANILLO: VS_ANILLO, FS_ANILLO: FS_ANILLO };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    (raiz.AstrosVisor = raiz.AstrosVisor || {}).shadersHaloYAnillo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
