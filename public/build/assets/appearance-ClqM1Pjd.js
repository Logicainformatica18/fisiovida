import{e as d,j as e,H as m}from"./app-B4iyA8e8.js";import{c as n}from"./button-B7N48VTJ.js";import{c as t}from"./createLucideIcon-YJ6PHR3I.js";import{H as u}from"./heading-Dv_e9T3t.js";import{A as h}from"./app-layout-BK216X9Z.js";import{S as x}from"./layout-BYVp8gKo.js";import"./app-logo-icon-WZapCDdy.js";import"./index-DtSA7efO.js";/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const y=[["rect",{width:"20",height:"14",x:"2",y:"3",rx:"2",key:"48i651"}],["line",{x1:"8",x2:"16",y1:"21",y2:"21",key:"1svkeh"}],["line",{x1:"12",x2:"12",y1:"17",y2:"21",key:"vw1qmm"}]],k=t("Monitor",y);/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const g=[["path",{d:"M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z",key:"a7tn18"}]],f=t("Moon",g);/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const b=[["circle",{cx:"12",cy:"12",r:"4",key:"4exip2"}],["path",{d:"M12 2v2",key:"tus03m"}],["path",{d:"M12 20v2",key:"1lh1kg"}],["path",{d:"m4.93 4.93 1.41 1.41",key:"149t6j"}],["path",{d:"m17.66 17.66 1.41 1.41",key:"ptbguv"}],["path",{d:"M2 12h2",key:"1t8f8n"}],["path",{d:"M20 12h2",key:"1q8mjw"}],["path",{d:"m6.34 17.66-1.41 1.41",key:"1m8zz5"}],["path",{d:"m19.07 4.93-1.41 1.41",key:"1shlcs"}]],j=t("Sun",b);function v({className:r="",...i}){const{appearance:s,updateAppearance:o}=d(),c=[{value:"light",icon:j,label:"Light"},{value:"dark",icon:f,label:"Dark"},{value:"system",icon:k,label:"System"}];return e.jsx("div",{className:n("inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800",r),...i,children:c.map(({value:a,icon:l,label:p})=>e.jsxs("button",{onClick:()=>o(a),className:n("flex items-center rounded-md px-3.5 py-1.5 transition-colors",s===a?"bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100":"text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60"),children:[e.jsx(l,{className:"-ml-1 h-4 w-4"}),e.jsx("span",{className:"ml-1.5 text-sm",children:p})]},a))})}const M=[{title:"Configuración de apariencia",href:"/settings/appearance"}];function z(){return e.jsxs(h,{breadcrumbs:M,children:[e.jsx(m,{title:"Configuración de apariencia"}),e.jsx(x,{children:e.jsxs("div",{className:"space-y-6",children:[e.jsx(u,{title:"Configuración de apariencia",description:"Actualiza la apariencia de tu cuenta"}),e.jsx(v,{})]})})]})}export{z as default};
