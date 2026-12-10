# Dolibuntu

[Français](fr/index.md) · [Development environment](development.md)

Dolibuntu is a Dolibarr theme in the style of GNOME applications (libadwaita) with Ubuntu's orange accent: white header bar, grey side menu, content on white rounded cards, flat tabs and menu entries, rounded buttons and fields, and a dark variant. It is an overlay on Dolibarr's default theme, eldy: every page keeps eldy's layout, and Dolibuntu changes colours, shapes, sizes and the font.

## Requirements

- Dolibarr 25 or later. Dolibarr 25 is the first version that loads the colours of a theme shipped in a module (charts, status badges). Dolibarr 24 and older are not supported.
- PHP 8.2 or later.

## Installation

1. Either deploy the `module_dolibuntu-x.y.zip` archive from the **Deploy/install external app/module** tab of **Home > Setup > Modules/Applications**, or unzip it into the `custom` directory of Dolibarr (you get `custom/dolibuntu/`).
2. Enable **Dolibuntu** in **Home > Setup > Modules/Applications**.

## Choosing the theme

- **For everybody**: **Home > Setup > Display > Skin and colors**, choose **dolibuntu**.
- **For one user only**: on the user's card, tab **User Display Setup**, tick **Use personal value** next to the theme and choose **dolibuntu**. Dolibarr's hidden setting `MAIN_FORCETHEME` forces one theme for everybody and disables personal choices.

## Dark mode

Dolibuntu has a dark variant, set for everybody in **Home > Setup > Display > Skin and colors**, **Dark theme mode**:

- **Always disabled**: light colours.
- **According to browser**: dark when the computer or the browser is set to a dark appearance.
- **Always enabled**: dark colours.

## Colours and font

- Buttons follow GNOME applications: the buttons of a card (Modify, Clone…) are grey, delete buttons are tinted red, and only the button that submits a form (Save, Create…) is orange.
- Colours customised on the **Skin and colors** page (top menu, left menu, title lines, lines, text, links, action buttons), for everybody or as a user's personal values, take precedence over Dolibuntu's colours. When the action button colour is customised, the buttons of a card take that colour, as with eldy. Without customisation, the colour fields of that page show Dolibuntu's colours.
- The font is Ubuntu Sans when it is installed on the user's computer; otherwise Dolibarr's usual fonts are used. Dolibuntu does not ship any font file. A font set by the administrator in Dolibarr's `THEME_FONT_FAMILY` setting takes precedence.

## Disabling the module

When Dolibuntu is disabled, Dolibarr would otherwise lose its stylesheet: the module puts eldy back as the theme for everybody when Dolibuntu was selected, and removes the users' personal choice of Dolibuntu (they then follow the theme for everybody).

## Known limitations

A few Dolibarr pages build the path of some images from the theme name and do not look into modules, so these images are missing with Dolibuntu (and with any theme shipped in a module), for example the calendar button next to date fields. This comes from Dolibarr itself; a fix is to be proposed to Dolibarr.
