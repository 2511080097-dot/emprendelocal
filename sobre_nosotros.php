<?php
/**
 * Portafolio individual de los integrantes de EmprendeLocal.
 */

require_once __DIR__ . '/includes/funciones.php';

$integrantes = [
    [
        'nombre' => 'Treezy Anjely Vilca Dipaz',
        'rol' => 'Administradora de base de datos',
        'biografia' => 'Tengo 19 años y soy estudiante de la carrera de Ingeniería de Sistemas en la Universidad Nacional de Cañete.',
        'aporte' => 'Me encago de la parte de la base de datos, asegurando que la información se almacene y recupere de manera eficiente y segura.',
        'foto' => 'treezy.jpeg',
        'github' => '',
        'instagram' => '@trzly.v',
        'telefono' => '921004843',
        'correo' => '2511130363@undc.edu.pe',
    ],
    [
        'nombre' => 'Luis Fernando Peña Silva',
        'rol' => 'Desarrollador Backend',
        'biografia' => 'Tengo 20 años y soy estudiante de la carrera de Ingeniería de Sistemas en la Universidad Nacional de Cañete.',
        'aporte' => 'Me encargo de desarrollar y mantener la parte backend del sistema, asegurando su correcto funcionamiento y escalabilidad.',
        'foto' => 'luis.jpeg',
        'github' => '',
        'instagram' => '@fern_ando190607',
        'telefono' => '928957829',
        'correo' => '2511130245@undc.edu.pe',
    ],
    [
        'nombre' => 'Ruth Karina Bautista Cuba',
        'rol' => 'Desarrolladora Frontend',
        'biografia' => 'Tengo 19 años y soy estudiante de la carrera de Ingeniería de Sistemas en la Universidad Nacional de Cañete.',
        'aporte' => 'Me encargo de desarrollar y mantener la parte frontend del sistema, asegurando una experiencia de usuario intuitiva y atractiva.',
        'foto' => 'ruth.jpeg',
        'github' => '',
        'instagram' => '@pulguita.33',
        'telefono' => '989432115',
        'correo' => '2511140382@undc.edu.pe',
    ],
    [
        'nombre' => 'Christian Aldair Cordero Zuñiga',
        'rol' => 'Desarrollador Web',
        'biografia' => 'Tengo 19 años y soy estudiante de la carrera de Ingeniería de Sistemas en la Universidad Nacional de Cañete.',
        'aporte' => 'Me encargo de desarrollar y mantener la parte web del sistema, asegurando su correcto funcionamiento y una buena experiencia de usuario.',
        'foto' => 'christian.jpg',
        'github' => '',
        'instagram' => '@chr_asld07',
        'telefono' => '956519518',
        'correo' => '2511080097@undc.edu.pe',
    ],
];

$titulo_pagina = 'Sobre nosotros';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-principal hero-principal--compacto">
    <svg class="hero-decoracion-svg" viewBox="0 0 1440 520" preserveAspectRatio="none" aria-hidden="true">
        <circle cx="1220" cy="110" r="220" fill="#22C55E" fill-opacity="0.32"/>
        <path d="M0 440 C 380 370, 740 500, 1440 390 L 1440 520 L 0 520 Z" fill="#FFFFFF" fill-opacity="0.14"/>
    </svg>
    <div class="container position-relative">
        <span class="hero-chip"><i class="bi bi-people-fill"></i> El equipo de EmprendeLocal</span>
        <h1 class="mt-3 mb-2">Sobre nosotros</h1>
    </div>
</section>

<section class="container pt-5 pb-2">
    <div class="card card-moderna reveal">
        <div class="card-body p-4 p-md-5">
            <div class="row g-4">
                <div class="col-md-6">
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2 mb-3">
                        Nuestro propósito
                    </span>
                    <div class="sobre-proposito-icono mb-3" aria-hidden="true">
                        <i class="bi bi-shop-window"></i>
                    </div>
                    <h2 class="h4 seccion-titulo mb-2">¿Qué es EmprendeLocal?</h2>
                    <p class="text-muted mb-0">
                        EmprendeLocal es un marketplace que reúne tiendas y productos de emprendedores de Cañete.
                        Ayuda a las personas a descubrir negocios locales, conocer sus productos y encontrar ofertas
                        en un solo lugar.
                    </p>
                </div>
                <div class="col-md-6">
                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2 mb-3">
                        La necesidad que atendemos
                    </span>
                    <div class="sobre-proposito-icono sobre-proposito-icono--necesidad mb-3" aria-hidden="true">
                        <i class="bi bi-megaphone-fill"></i>
                    </div>
                    <h2 class="h4 seccion-titulo mb-2">Más visibilidad para los negocios locales</h2>
                    <p class="text-muted mb-0">
                        Muchos emprendimientos tienen dificultades para llegar a nuevos clientes y mostrar lo que ofrecen.
                        La plataforma busca acercar a compradores y negocios de la provincia mediante un espacio digital
                        común, sencillo de explorar.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="portfolio-intro text-center mx-auto mb-5 reveal">
        <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2 mb-3">
            Portafolio del equipo
        </span>
        <h2 class="h3 seccion-titulo mb-2">Perfiles</h2>
        <p class="text-muted mb-0">
            Cada persona es integrante del equipo que contribuyó al desarrollo de EmprendeLocal.
        </p>
    </div>

    <div class="d-grid gap-4">
        <?php foreach ($integrantes as $indice => $integrante): ?>
            <?php
            $numero = str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT);
            $nombre = trim($integrante['nombre']);
            $rol = trim($integrante['rol']);
            $foto = trim($integrante['foto']);
            $rutaFoto = __DIR__ . '/assets/img/equipo/' . basename($foto);
            $tieneFoto = $foto !== '' && is_file($rutaFoto);
            $pendiente = $nombre === '' && $rol === '' && trim($integrante['biografia']) === '';
            ?>
            <article class="portfolio-integrante reveal <?php echo $indice % 2 === 1 ? 'portfolio-integrante--invertido' : ''; ?>">
                <div class="portfolio-integrante-media">
                    <?php if ($tieneFoto): ?>
                        <img class="portfolio-integrante-foto"
                             src="<?php echo BASE_URL; ?>/assets/img/equipo/<?php echo rawurlencode(basename($foto)); ?>"
                             alt="Fotografía de <?php echo e($nombre !== '' ? $nombre : 'integrante ' . $numero); ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="portfolio-foto-pendiente">
                            <span class="portfolio-foto-numero"><?php echo $numero; ?></span>
                            <i class="bi bi-person-vcard" aria-hidden="true"></i>
                            <span>Fotografía del integrante</span>
                            <small>Pendiente de agregar</small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="portfolio-integrante-contenido">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="portfolio-etiqueta">Integrante <?php echo $numero; ?></span>
                        <?php if ($pendiente): ?>
                            <span class="portfolio-estado">Perfil por completar</span>
                        <?php endif; ?>
                    </div>

                    <h2 class="portfolio-integrante-nombre">
                        <?php echo e($nombre !== '' ? $nombre : 'Nombre del integrante'); ?>
                    </h2>
                    <p class="portfolio-integrante-rol">
                        <?php echo e($rol !== '' ? $rol : 'Cargo o función dentro del proyecto'); ?>
                    </p>
                    <p class="portfolio-biografia">
                        <?php echo e(trim($integrante['biografia']) !== ''
                            ? $integrante['biografia']
                            : 'Aquí irá la presentación personal y la experiencia de este integrante.'); ?>
                    </p>

                    <div class="portfolio-aporte">
                        <span class="portfolio-campo-titulo">
                            <i class="bi bi-stars me-2"></i>Aporte al proyecto
                        </span>
                        <p class="mb-0">
                            <?php echo e(trim($integrante['aporte']) !== ''
                                ? $integrante['aporte']
                                : 'Se detallarán sus responsabilidades, trabajos y contribuciones.'); ?>
                        </p>
                    </div>

                    <div class="portfolio-enlaces mt-4">
                        <span class="portfolio-campo-titulo d-block mb-2">Contacto:</span>
                        <?php $hayEnlaces = false; ?>
                        <?php if (trim($integrante['correo']) !== ''): ?>
                            <?php $hayEnlaces = true; ?>
                            <span class="portfolio-enlace">
                                <i class="bi bi-envelope-fill"></i>
                                <?php echo e($integrante['correo']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (trim($integrante['telefono']) !== ''): ?>
                            <?php $hayEnlaces = true; ?>
                            <span class="portfolio-enlace">
                                <i class="bi bi-telephone-fill"></i>
                                <?php echo e($integrante['telefono']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (trim($integrante['github']) !== ''): ?>
                            <?php $hayEnlaces = true; ?>
                            <span class="portfolio-enlace">
                                <i class="bi bi-github"></i>
                                <?php echo e($integrante['github']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (trim($integrante['instagram']) !== ''): ?>
                            <?php $hayEnlaces = true; ?>
                            <span class="portfolio-enlace">
                                <i class="bi bi-instagram"></i>
                                <?php echo e($integrante['instagram']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!$hayEnlaces): ?>
                            <span class="small text-muted">Los enlaces se añadirán al completar el perfil.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
