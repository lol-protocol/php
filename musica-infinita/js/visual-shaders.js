/*
 * Shaders de la MilkDrop en WebGL2 y el compilador de programas.
 *
 * Solo navegador: se carga antes de visual-milkdrop-gl.js.
 */
(function (raiz) {
  'use strict';

  const VS = '#version 300 es\nin vec2 p; out vec2 uv; void main(){ uv = p*0.5+0.5; gl_Position = vec4(p,0.,1.); }';

  const FS_WARP = [
    '#version 300 es',
    'precision highp float;',
    'in vec2 uv; out vec4 color;',
    'uniform sampler2D previo; uniform float zoom, rot, warp, warpFrec, decay, tono, tiempo, pulso, caleido, aspecto;',
    'vec3 girarTono(vec3 c, float a){',
    '  const vec3 k = vec3(0.57735);',
    '  float ca = cos(a);',
    '  return c*ca + cross(k,c)*sin(a) + k*dot(k,c)*(1.0-ca);',
    '}',
    'void main(){',
    '  vec2 c = uv - 0.5; c.x *= aspecto;',
    '  if (caleido > 0.5) { c = abs(c); }',
    '  float r = length(c);',
    '  float a = rot*(1.0+pulso*2.0) + warp*4.0*sin(r*8.0 - tiempo*0.7);',
    '  c = mat2(cos(a), -sin(a), sin(a), cos(a)) * c;',
    '  c /= zoom + pulso*0.025;',
    '  c += warp * vec2(sin(c.y*warpFrec + tiempo*1.1), cos(c.x*warpFrec*1.3 + tiempo*0.9));',
    '  c.x /= aspecto;',
    '  vec3 s = texture(previo, c + 0.5).rgb;',
    // un leve desenfoque evita el "aliasing" del zoom repetido
    '  vec2 px = vec2(1.0)/vec2(textureSize(previo,0));',
    '  s = s*0.6 + 0.1*(texture(previo, c+0.5+vec2(px.x,0.)).rgb + texture(previo, c+0.5-vec2(px.x,0.)).rgb + texture(previo, c+0.5+vec2(0.,px.y)).rgb + texture(previo, c+0.5-vec2(0.,px.y)).rgb);',
    '  s = girarTono(s, tono*6.2831);',
    '  color = vec4(s*decay - 0.002, 1.0);',
    '}',
  ].join('\n');

  const VS_LINEA = '#version 300 es\nin vec2 p; in float b; out float brillo; uniform float aspecto; void main(){ brillo=b; gl_Position = vec4(p.x/aspecto, p.y, 0., 1.); gl_PointSize = 3.0; }';
  const FS_LINEA = '#version 300 es\nprecision mediump float; in float brillo; out vec4 color; uniform vec3 col; void main(){ color = vec4(col*brillo, 1.0); }';
  const FS_PANTALLA = [
    '#version 300 es',
    'precision mediump float;',
    'in vec2 uv; out vec4 color; uniform sampler2D tex; uniform float brillo;',
    'void main(){ vec3 c = texture(tex, uv).rgb * brillo; c = c/(1.0+c*0.25); color = vec4(pow(c, vec3(0.9)), 1.0); }',
  ].join('\n');

  function compilar(gl, vs, fs) {
    function sh(tipo, src) {
      const s = gl.createShader(tipo);
      gl.shaderSource(s, src);
      gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
      return s;
    }
    const p = gl.createProgram();
    gl.attachShader(p, sh(gl.VERTEX_SHADER, vs));
    gl.attachShader(p, sh(gl.FRAGMENT_SHADER, fs));
    gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(p));
    const u = {};
    const n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS);
    for (let i = 0; i < n; i++) {
      const info = gl.getActiveUniform(p, i);
      u[info.name] = gl.getUniformLocation(p, info.name);
    }
    return { p: p, u: u };
  }

  raiz.VisualShaders = {
    VS: VS,
    FS_WARP: FS_WARP,
    VS_LINEA: VS_LINEA,
    FS_LINEA: FS_LINEA,
    FS_PANTALLA: FS_PANTALLA,
    compilar: compilar,
  };
})(typeof globalThis !== 'undefined' ? globalThis : this);
