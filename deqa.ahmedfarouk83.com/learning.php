<!DOCTYPE html>
<html>
<head>
    <style>
       .d1{
           background:yellow;
       } 
       
       .d2, .d3, .d4 {
    width: 29%; /* يمكنك الإبقاء عليها أو التحكم بها من خلال flex */
    padding: 1%;
    margin: 1%;
}

/* لا تنسى الخلفيات */
.d2 { background: red; }
.d3 { background: blue; }
.d4 { background: grey; }
       
        .d5{
           background:yellow;
       }
       .row-container{
           display: flex; /* هذا هو السحر كله */
    justify-content: space-around;
            background:#dddddd;
       }
        
    </style>
   
    </head>   
  <body>
      <div class="d1">
          <h1>aaaaaa</h1>
           <h1>aaaaaa</h1>
            <h1>aaaaaa</h1>
             <h1>aaaaaa</h1>
      </div>
      <div class="row-container">
      <div class="d2">
          <h1>bbbbbbb</h1>
            <h1>bbbbbbb</h1>
           
      </div>
      <div class="d3">
          <h1>ccccccc</h1>
           <h1>ccccccc</h1>
            <h1>ccccccc</h1>
             <h1>ccccccc</h1>
      </div>
      <div class="d4">
          <h1>ddddddd</h1>
           <h1>dddddd</h1>
            <h1>ddddd</h1>
             <h1>ddddd</h1>
      </div>
       </div>
       <div class="d5">
          <h1>aaaaaa</h1>
           <h1>aaaaaa</h1>
            <h1>aaaaaa</h1>
             <h1>aaaaaa</h1>
      </div>
   
  </body>  
    
    
 
    
    
</html>