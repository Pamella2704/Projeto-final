"use strict";
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024; 
const ALLOWED_TYPES    = ["image/jpeg", "image/png", "image/gif", "image/webp"];

function mostrarErro(campo, mensagem) {
    let erroEl = campo.parentElement.querySelector(".erro-inline");
    if (!erroEl) {
        erroEl = document.createElement("span");
        erroEl.className = "erro-inline";
        erroEl.style.cssText = "color: #FF007F; font-size: 12px; margin-top: 4px; display: block;";
        campo.parentElement.appendChild(erroEl);
    }
    erroEl.textContent = mensagem;
    campo.style.borderColor = "#FF007F";
}

function limparErro(campo) {
    const erroEl = campo.parentElement.querySelector(".erro-inline");
    if (erroEl) erroEl.remove();
    campo.style.borderColor = "";
}

function limparErroAoDigitar(campo) {
    campo.addEventListener("input", function () { limparErro(this); });
    campo.addEventListener("change", function () { limparErro(this); });
}

function validarCamposTexto() {
    const campos = [
        { id: "jogo_titulo",      msg: "Informe o nome do jogo."          },
        { id: "trofeu_nome",      msg: "Informe o nome do troféu."        },
        { id: "plataforma",       msg: "Informe a plataforma."            },
        { id: "estrategia_texto", msg: "Descreva a estratégia do guia."   },
    ];

    let valido = true;
    campos.forEach(function ({ id, msg }) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.value.trim() === "") {
            mostrarErro(el, msg);
            valido = false;
        } else {
            limparErro(el);
        }
    });
    return valido;
}

function validarImagem(obrigatorio) {
    const input = document.getElementById("printscreen");
    if (!input) return true;

    if (obrigatorio && input.files.length === 0) {
        mostrarErro(input, "Selecione uma imagem para o guia.");
        return false;
    }

    if (input.files.length > 0) {
        const arquivo = input.files[0];

        if (!ALLOWED_TYPES.includes(arquivo.type)) {
            mostrarErro(input, "Formato inválido. Use JPEG, PNG, GIF ou WebP.");
            return false;
        }

        if (arquivo.size > UPLOAD_MAX_BYTES) {
            mostrarErro(input, "A imagem deve ter no máximo 5 MB.");
            return false;
        }

        limparErro(input);
    }

    return true;
}

document.addEventListener("DOMContentLoaded", function () {

    const formCadastro = document.getElementById("formGuiaComunidade");
    if (formCadastro) {
        ["jogo_titulo", "trofeu_nome", "plataforma", "estrategia_texto", "printscreen"]
            .forEach(function (id) {
                const el = document.getElementById(id);
                if (el) limparErroAoDigitar(el);
            });

        formCadastro.addEventListener("submit", function (event) {
            const textoOk  = validarCamposTexto();
            const imagemOk = validarImagem(true); 

            if (!textoOk || !imagemOk) {
                event.preventDefault();
                const primeiroErro = formCadastro.querySelector(".erro-inline");
                if (primeiroErro) {
                    primeiroErro.previousElementSibling?.focus?.();
                    primeiroErro.scrollIntoView({ behavior: "smooth", block: "center" });
                }
            }
        });
    }

    const formEditar = document.getElementById("formGuiaComunidade");
    const modoEdicao = formEditar?.dataset.modo === "edicao";

    if (formEditar && modoEdicao) {
        ["jogo_titulo", "trofeu_nome", "plataforma", "estrategia_texto", "printscreen"]
            .forEach(function (id) {
                const el = document.getElementById(id);
                if (el) limparErroAoDigitar(el);
            });

        formEditar.addEventListener("submit", function (event) {
            const textoOk  = validarCamposTexto();
            const imagemOk = validarImagem(false); 
            if (!textoOk || !imagemOk) {
                event.preventDefault();
                const primeiroErro = formEditar.querySelector(".erro-inline");
                if (primeiroErro) {
                    primeiroErro.scrollIntoView({ behavior: "smooth", block: "center" });
                }
            }
        });
    }
});