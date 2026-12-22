// Isolated SMTP receiver for V2 integration tests. Never relays mail externally.
const net=require('node:net'),fs=require('node:fs'),path=require('node:path');
const file=path.join(__dirname,'smtp-test-messages.json');fs.writeFileSync(file,'[]');
const server=net.createServer(socket=>{socket.setEncoding('utf8');socket.write('220 localhost FoodFast test SMTP\r\n');let buffer='',dataMode=false,message=[];
 socket.on('data',chunk=>{buffer+=chunk;let at;while((at=buffer.indexOf('\r\n'))>=0){const line=buffer.slice(0,at);buffer=buffer.slice(at+2);
  if(dataMode){if(line==='.') {const all=JSON.parse(fs.readFileSync(file));all.push(message.join('\r\n'));fs.writeFileSync(file,JSON.stringify(all));message=[];dataMode=false;socket.write('250 2.0.0 Accepted for local test\r\n');}else message.push(line.replace(/^\.\./,'.'));continue;}
  const command=line.split(' ')[0].toUpperCase();
  if(command==='EHLO'||command==='HELO')socket.write('250-localhost\r\n250 8BITMIME\r\n');
  else if(command==='MAIL'||command==='RCPT'||command==='RSET'||command==='NOOP')socket.write('250 OK\r\n');
  else if(command==='DATA'){dataMode=true;socket.write('354 End with .\r\n');}
  else if(command==='QUIT'){socket.end('221 Bye\r\n');}
  else socket.write('502 Unsupported\r\n');
 }});socket.on('error',()=>{});
});
server.listen(2526,'127.0.0.1',()=>console.log('V2 test SMTP listening on loopback2526; no relay.'));
