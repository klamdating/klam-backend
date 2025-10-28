const { DataTypes } = require('sequelize');
module.exports = (sequelize) => {
  const Stage = sequelize.define(
    "stages",
    {
      id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
        primaryKey: true,
        autoIncrement: true,
      },
	   user_id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: null,
      },
      arn: {
        type: DataTypes.STRING(500),
        defaultValue: null,
      },
	  name: {
        type: DataTypes.STRING(500),
        defaultValue: null,
      },
      title: {
        type: DataTypes.STRING(500),
        defaultValue: null,
      },
	  roomIdentifier: {
        type: DataTypes.STRING(500),
        defaultValue: null,
      },
	  roomId: {
        type: DataTypes.STRING(500),
        defaultValue: null,
      },
      total: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: 0,
      },
      status: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: 1,
      },
      created_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
      updated_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
    },
    {
      engine: "InnoDB",
      charset: "utf8mb4",
      paranoid: true,
      timestamps: false,
    }
  );
  return Stage;
};