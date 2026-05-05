document.querySelector("#enviar").addEventListener("submit", comprobar);

function comprobar(e){   
    console.log(e)
    alert("comprobando")

    e.preventDefault();
    let dato1 = Number(document.querySelector("#campo1").value);

    if(dato1 < 0){
        alert("dato correcto")
    }else{
        document.querySelector("#enviar").submit();
    }
}

//BACKOFFICE:
//PHP -> SELECT obtener todos los servicios, añadir servicios -> va al formulario con un insert para añadirlo a la base de datos y que aparezca en servicios, 
// borrar servicios
// modificar servicios -> SELECT  queremos modificar el nombre o precio del servicio
//FRONT END
//formulario.html
//script.js