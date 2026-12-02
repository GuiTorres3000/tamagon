#!/usr/bin/env python3
"""Gera sql/tamagon.sql (DDL + seed). Rodar: python3 gen_sql.py"""

def q(v):
    if v is None:
        return "NULL"
    if isinstance(v, (int, float)):
        return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"

DDL = """-- Tamagon: banco de dados (MySQL 8)
-- Importe em um banco já criado (ex.: pelo phpMyAdmin > Importar).
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mensagens, pedido_itens, pedidos, criatura_habilidades, criaturas, habilidades, itens, especies, usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- 1) usuarios (cadastro simples)
CREATE TABLE usuarios (
  id_usuario        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome              VARCHAR(60)  NOT NULL,
  email             VARCHAR(120) NOT NULL,
  senha_hash        VARCHAR(255) NOT NULL,
  foto              VARCHAR(80)  NULL,
  papel             ENUM('jogador','admin') NOT NULL DEFAULT 'jogador',
  moedas            INT UNSIGNED NOT NULL DEFAULT 0,
  arena_max         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  codigo_time       CHAR(8)      NOT NULL,
  reset_hash        CHAR(64)     NULL,
  reset_expira      DATETIME     NULL,
  tentativas        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_ate     DATETIME     NULL,
  aceitou_termos_em DATETIME     NOT NULL,
  criado_em         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_email (email),
  UNIQUE KEY uq_usuarios_codigo (codigo_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) especies (cadastro simples). Cada espécie evolui para uma de duas formas (forma1 = ramo 1, forma2 = ramo 2)
CREATE TABLE especies (
  id_especie        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome              VARCHAR(40)  NOT NULL,
  slug              VARCHAR(40)  NOT NULL,
  descricao         VARCHAR(400) NOT NULL,
  papel             ENUM('burst','tank','suporte','assassino','controle') NOT NULL,
  cor               CHAR(7)      NOT NULL,
  imagem            VARCHAR(80)  NOT NULL,
  vida_base         SMALLINT UNSIGNED NOT NULL,
  ataque_base       SMALLINT UNSIGNED NOT NULL,
  velocidade_base   SMALLINT UNSIGNED NOT NULL,
  preco_adocao      INT UNSIGNED NOT NULL DEFAULT 60,
  combo_nome        VARCHAR(60)  NOT NULL,
  combo_descricao   VARCHAR(240) NOT NULL,
  combo_gatilho     ENUM('aliado_agiu','alvo_ferido') NOT NULL,
  combo_parceiro    INT UNSIGNED NULL,
  combo_tipo        ENUM('area','amplifica') NOT NULL,
  combo_mult        DECIMAL(4,2) NOT NULL,
  forma1_nome       VARCHAR(40)  NOT NULL,
  forma1_slug       VARCHAR(40)  NOT NULL,
  forma2_nome       VARCHAR(40)  NOT NULL,
  forma2_slug       VARCHAR(40)  NOT NULL,
  PRIMARY KEY (id_especie),
  UNIQUE KEY uq_especies_slug (slug),
  KEY ix_especies_parceiro (combo_parceiro),
  CONSTRAINT fk_especies_parceiro FOREIGN KEY (combo_parceiro) REFERENCES especies (id_especie) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) itens (cadastro simples)
CREATE TABLE itens (
  id_item           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome              VARCHAR(40)  NOT NULL,
  descricao         VARCHAR(240) NOT NULL,
  tipo              ENUM('comida','descanso') NOT NULL,
  icone             VARCHAR(8)   NOT NULL,
  efeito_fome       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  efeito_energia    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  buff_ataque       DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  preco             INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) habilidades (cadastro simples; nós da árvore de evolução de cada espécie)
--    ramo 0 = assinatura (vem pronta); ramos 1 e 2 são excludentes entre si.
CREATE TABLE habilidades (
  id_habilidade     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_especie        INT UNSIGNED NOT NULL,
  nome              VARCHAR(40)  NOT NULL,
  descricao         VARCHAR(240) NOT NULL,
  ramo              TINYINT UNSIGNED NOT NULL,
  tier              TINYINT UNSIGNED NOT NULL,
  custo_pontos      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  id_requisito      INT UNSIGNED NULL,
  tipo              ENUM('ativa','passiva','combo') NOT NULL,
  efeito            ENUM('dano','cura','escudo','provocar','veneno') NULL,
  alvo              ENUM('inimigo','todos_inimigos','aliado','todos_aliados','si') NULL,
  valor             DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  recarga           TINYINT UNSIGNED NOT NULL DEFAULT 0,
  stat              ENUM('vida','ataque','velocidade') NULL,
  PRIMARY KEY (id_habilidade),
  KEY ix_habilidades_especie (id_especie),
  CONSTRAINT fk_habilidades_especie FOREIGN KEY (id_especie) REFERENCES especies (id_especie) ON DELETE CASCADE,
  CONSTRAINT fk_habilidades_req FOREIGN KEY (id_requisito) REFERENCES habilidades (id_habilidade) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) criaturas (1..n: um usuário tem várias criaturas; cada uma pertence a uma espécie)
CREATE TABLE criaturas (
  id_criatura       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario        INT UNSIGNED NOT NULL,
  id_especie        INT UNSIGNED NOT NULL,
  apelido           VARCHAR(30)  NOT NULL,
  nivel             TINYINT UNSIGNED NOT NULL DEFAULT 1,
  xp                INT UNSIGNED NOT NULL DEFAULT 0,
  pontos            TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fome              TINYINT UNSIGNED NOT NULL DEFAULT 100,
  energia           TINYINT UNSIGNED NOT NULL DEFAULT 100,
  buff_ataque       DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  no_time           TINYINT(1)   NOT NULL DEFAULT 0,
  ordem_time        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_criatura),
  KEY ix_criaturas_usuario (id_usuario, no_time, ordem_time),
  KEY ix_criaturas_especie (id_especie),
  CONSTRAINT fk_criaturas_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_criaturas_especie FOREIGN KEY (id_especie) REFERENCES especies (id_especie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) criatura_habilidades (n..n: criaturas x habilidades desbloqueadas)
CREATE TABLE criatura_habilidades (
  id_criatura       INT UNSIGNED NOT NULL,
  id_habilidade     INT UNSIGNED NOT NULL,
  desbloqueada_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_criatura, id_habilidade),
  KEY ix_ch_habilidade (id_habilidade),
  CONSTRAINT fk_ch_criatura FOREIGN KEY (id_criatura) REFERENCES criaturas (id_criatura) ON DELETE CASCADE,
  CONSTRAINT fk_ch_habilidade FOREIGN KEY (id_habilidade) REFERENCES habilidades (id_habilidade) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) pedidos (carrinho e compras; 1..n com usuarios)
CREATE TABLE pedidos (
  id_pedido         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario        INT UNSIGNED NOT NULL,
  status            ENUM('aberto','pago') NOT NULL DEFAULT 'aberto',
  total             INT UNSIGNED NOT NULL DEFAULT 0,
  criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pago_em           DATETIME NULL,
  PRIMARY KEY (id_pedido),
  KEY ix_pedidos_usuario (id_usuario, status),
  CONSTRAINT fk_pedidos_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) pedido_itens (n..n: pedidos x itens; 'usada' controla o estoque do jogador)
CREATE TABLE pedido_itens (
  id_pedido         INT UNSIGNED NOT NULL,
  id_item           INT UNSIGNED NOT NULL,
  quantidade        SMALLINT UNSIGNED NOT NULL,
  usada             SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  preco_unit        INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_pedido, id_item),
  KEY ix_pi_item (id_item),
  CONSTRAINT fk_pi_pedido FOREIGN KEY (id_pedido) REFERENCES pedidos (id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_pi_item FOREIGN KEY (id_item) REFERENCES itens (id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) mensagens (1..n com criaturas: a conversa entre o dono e a criatura; é a "memória" dela)
CREATE TABLE mensagens (
  id_mensagem       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_criatura       INT UNSIGNED NOT NULL,
  autor             ENUM('dono','criatura') NOT NULL,
  texto             VARCHAR(600) NOT NULL,
  fonte             ENUM('gemini','local') NULL,
  criado_em         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mensagem),
  KEY ix_mensagens_criatura (id_criatura, id_mensagem),
  CONSTRAINT fk_mensagens_criatura FOREIGN KEY (id_criatura) REFERENCES criaturas (id_criatura) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

"""

# ----- espécies -----
# (id, nome, slug, descricao, papel, cor, vida, atk, vel, combo_nome, combo_desc, gatilho, parceiro, tipo, mult,
#  forma1_nome, forma1_slug, forma2_nome, forma2_slug)
ESPECIES = [
    (1, "Voltuga", "voltuga",
     "Tartaruguinha com um raio na cabeça. Lenta, carregada de estática e muito difícil de derrubar.",
     "tank", "#3FB8AF", 80, 9, 4,
     "Casco Carregado", "Se o Macaquito agiu antes neste turno, o escudo do Casco Elétrico fica bem maior.",
     "aliado_agiu", 2, "amplifica", 1.60,
     "Tartaruga do Tempo", "tempo", "Tartaruga Trovão", "trovao"),
    (2, "Macaquito", "macaquito",
     "Macaquinho comum, rápido e brincalhão. Arremessa o que estiver na mão.",
     "burst", "#C98A4B", 58, 12, 9,
     "Bananada Geral", "Se a Topeta agiu antes neste turno, a Banana Arremessada acerta todos os inimigos.",
     "aliado_agiu", 3, "area", 0.60,
     "Macaco de Grama", "grama", "Macaco de Pedra", "pedra"),
    (3, "Topeta", "topeta",
     "Foca de topete caprichado. Espera o momento certo e termina o serviço.",
     "assassino", "#8FB3D9", 62, 11, 7,
     "Maré Alta", "Se o alvo já foi ferido neste turno, o Jato d'Água causa muito mais dano.",
     "alvo_ferido", None, "amplifica", 1.70,
     "Mini Baleia", "baleia", "Foca Voadora", "voadora"),
    (4, "Patocó", "patoco",
     "Pato gordinho com uma espiral na testa. Deixa qualquer um tonto.",
     "controle", "#F2C94C", 55, 13, 6,
     "Espiral Dupla", "Se a Topeta agiu antes neste turno, a Espiral Hipnótica atinge todos os inimigos.",
     "aliado_agiu", 3, "area", 0.60,
     "Pato Psíquico", "psiquico", "Pato Coral", "coral"),
]

# ----- habilidades por espécie -----
# raiz: (nome, desc, efeito, alvo, valor, recarga)
# ramo: (t1(nome,desc,stat,valor), t2(nome,desc,efeito,alvo,valor,recarga), t3(nome,desc,valor))
# Liberar o tier 1 de um ramo evolui a criatura para a forma daquele ramo.
HAB = {
 1: dict(raiz=("Casco Elétrico", "Atrai os ataques por 2 turnos e ganha escudo.", "provocar", "si", 3.0, 1),
         r1=(("Relógio Interno", "Evolui para Tartaruga do Tempo. Velocidade +60%.", "velocidade", 0.60),
             ("Rebobinar", "Volta o tempo de um aliado e cura a vida dele.", "cura", "aliado", 1.8, 2),
             ("Ampulheta", "Combo da espécie fica mais forte.", 0.30)),
         r2=(("Alta Voltagem", "Evolui para Tartaruga Trovão. Ataque +40%.", "ataque", 0.40),
             ("Tempestade", "Raios em todos os inimigos.", "dano", "todos_inimigos", 0.9, 2),
             ("Para-raios", "Combo da espécie fica mais forte.", 0.30))),
 2: dict(raiz=("Banana Arremessada", "Dano forte em um inimigo.", "dano", "inimigo", 1.5, 1),
         r1=(("Fotossíntese", "Evolui para Macaco de Grama. Vida +20%.", "vida", 0.20),
             ("Brotar", "Cura um aliado.", "cura", "aliado", 1.5, 2),
             ("Cipó", "Combo da espécie fica mais forte.", 0.25)),
         r2=(("Pele de Pedra", "Evolui para Macaco de Pedra. Vida +35%.", "vida", 0.35),
             ("Muralha de Pedra", "Dá escudo a um aliado.", "escudo", "aliado", 2.2, 2),
             ("Avalanche", "Combo da espécie fica mais forte.", 0.25))),
 3: dict(raiz=("Jato d'Água", "Dano forte em um inimigo.", "dano", "inimigo", 1.4, 1),
         r1=(("Barriga Cheia", "Evolui para Mini Baleia. Vida +40%.", "vida", 0.40),
             ("Onda", "Dano em todos os inimigos.", "dano", "todos_inimigos", 0.8, 2),
             ("Correnteza", "Combo da espécie fica mais forte.", 0.30)),
         r2=(("Asas de Espuma", "Evolui para Foca Voadora. Velocidade +45%.", "velocidade", 0.45),
             ("Mergulho", "Dano muito forte em um inimigo.", "dano", "inimigo", 2.1, 2),
             ("Rasante", "Combo da espécie fica mais forte.", 0.30))),
 4: dict(raiz=("Espiral Hipnótica", "Deixa um inimigo tonto (dano por 3 turnos).", "veneno", "inimigo", 0.6, 1),
         r1=(("Mente Aberta", "Evolui para Pato Psíquico. Ataque +30%.", "ataque", 0.30),
             ("Onda Mental", "Dano muito forte em um inimigo.", "dano", "inimigo", 2.0, 2),
             ("Terceiro Olho", "Combo da espécie fica mais forte.", 0.25)),
         r2=(("Recife", "Evolui para Pato Coral. Vida +25%.", "vida", 0.25),
             ("Barreira de Coral", "Dá escudo a um aliado.", "escudo", "aliado", 2.4, 2),
             ("Maré de Coral", "Combo da espécie fica mais forte.", 0.25))),
}

ITENS = [
    ("Biscoito", "Lanche simples. Mata a fome sem frescura.", "comida", "🍪", 25, 0, 0.00, 8),
    ("Fruta Brilhante", "Doce e leve. Dá um gás de ataque na próxima arena.", "comida", "🍎", 35, 10, 0.05, 14),
    ("Banquete", "Refeição completa. Fome lá em cima e ataque reforçado na próxima arena.", "comida", "🍲", 60, 0, 0.10, 22),
    ("Soneca", "Cochilo rápido que devolve um pouco de energia.", "descanso", "💤", 0, 30, 0.00, 10),
    ("Chá Calmante", "Relaxa e alimenta um pouquinho.", "descanso", "🍵", 10, 45, 0.00, 15),
    ("Cama Macia", "Noite inteira de sono. Energia quase cheia.", "descanso", "🛏️", 0, 70, 0.00, 24),
]

out = [DDL]
out.append("-- ---------- Dados iniciais ----------")
out.append("SET FOREIGN_KEY_CHECKS = 0;")

out.append("INSERT INTO especies (id_especie, nome, slug, descricao, papel, cor, imagem, vida_base, ataque_base, velocidade_base, preco_adocao, combo_nome, combo_descricao, combo_gatilho, combo_parceiro, combo_tipo, combo_mult, forma1_nome, forma1_slug, forma2_nome, forma2_slug) VALUES")
rows = []
for (i, nome, slug, desc, papel, cor, vida, atk, vel, cn, cd, cg, cp, ct, cm, f1n, f1s, f2n, f2s) in ESPECIES:
    rows.append("  (%s)" % ", ".join(q(x) for x in (i, nome, slug, desc, papel, cor, "assets/img/criaturas/%s.png" % slug, vida, atk, vel, 60, cn, cd, cg, cp, ct, cm, f1n, f1s, f2n, f2s)))
out.append(",\n".join(rows) + ";")

out.append("INSERT INTO itens (nome, descricao, tipo, icone, efeito_fome, efeito_energia, buff_ataque, preco) VALUES")
out.append(",\n".join("  (%s)" % ", ".join(q(x) for x in it) for it in ITENS) + ";")

hrows = []
for esp, d in HAB.items():
    base = (esp - 1) * 7
    n, desc, ef, alvo, val, rc = d["raiz"]
    hrows.append((base + 1, esp, n, desc, 0, 0, 0, None, "ativa", ef, alvo, val, rc, None))
    for r, key in ((1, "r1"), (2, "r2")):
        t1, t2, t3 = d[key]
        b = base + (2 if r == 1 else 5)
        hrows.append((b, esp, t1[0], t1[1], r, 1, 1, base + 1, "passiva", None, None, t1[3], 0, t1[2]))
        hrows.append((b + 1, esp, t2[0], t2[1], r, 2, 1, b, "ativa", t2[2], t2[3], t2[4], t2[5], None))
        hrows.append((b + 2, esp, t3[0], t3[1], r, 3, 2, b + 1, "combo", None, None, t3[2], 0, None))
hrows.sort(key=lambda x: x[0])
out.append("INSERT INTO habilidades (id_habilidade, id_especie, nome, descricao, ramo, tier, custo_pontos, id_requisito, tipo, efeito, alvo, valor, recarga, stat) VALUES")
out.append(",\n".join("  (%s)" % ", ".join(q(x) for x in r) for r in hrows) + ";")
out.append("SET FOREIGN_KEY_CHECKS = 1;\n")

import os
dest = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "sql", "schema_comentado.sql")
with open(dest, "w", encoding="utf-8") as f:
    f.write("\n".join(out))
print("ok ->", dest, "| habilidades:", len(hrows))
