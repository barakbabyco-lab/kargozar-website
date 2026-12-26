'use strict';
const {webcrypto}=require('node:crypto');
const assert=(condition,message)=>{if(!condition)throw new Error(message)};
(async()=>{
 const pass='Kargozar-Test-Backup-2026',wrong='wrong-password';
 const salt=webcrypto.getRandomValues(new Uint8Array(16));
 const iv=webcrypto.getRandomValues(new Uint8Array(12));
 const material=await webcrypto.subtle.importKey('raw',new TextEncoder().encode(pass),'PBKDF2',false,['deriveKey']);
 const key=await webcrypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:250000,hash:'SHA-256'},material,{name:'AES-GCM',length:256},false,['encrypt','decrypt']);
 const payload={people:[{id:'p1'}],goods:[{id:'g1'}],docs:[{id:'d1'}],journal:[{debit:100,credit:100}],stock:{g1:2},counters:{}};
 const cipher=await webcrypto.subtle.encrypt({name:'AES-GCM',iv},key,new TextEncoder().encode(JSON.stringify(payload)));
 const material2=await webcrypto.subtle.importKey('raw',new TextEncoder().encode(pass),'PBKDF2',false,['deriveKey']);
 const key2=await webcrypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:250000,hash:'SHA-256'},material2,{name:'AES-GCM',length:256},false,['encrypt','decrypt']);
 const plain=await webcrypto.subtle.decrypt({name:'AES-GCM',iv},key2,cipher);
 assert(JSON.stringify(JSON.parse(new TextDecoder().decode(plain)))===JSON.stringify(payload),'Encrypted backup roundtrip must preserve payload');
 const wrongMaterial=await webcrypto.subtle.importKey('raw',new TextEncoder().encode(wrong),'PBKDF2',false,['deriveKey']);
 const wrongKey=await webcrypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:250000,hash:'SHA-256'},wrongMaterial,{name:'AES-GCM',length:256},false,['decrypt']);
 let rejected=false;try{await webcrypto.subtle.decrypt({name:'AES-GCM',iv},wrongKey,cipher)}catch(e){rejected=true}
 assert(rejected,'Wrong password must not decrypt the backup');
 console.log('PASS: AES-256-GCM/PBKDF2 backup roundtrip and wrong-password rejection');
})().catch(e=>{console.error(e);process.exit(1)});
